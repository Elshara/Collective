<?php
/**
 * A person who uses the network through its web pages, without JavaScript: follows links, fills in forms, uploads files.
 *
 * Every page is checked: a server error, a PHP message in the page or an unexpected status ends the test.
 */
class Visitor {

    /** Name in error messages */
    public $name;
    /** Address of the network, without a slash at the end */
    public $origin;
    /** The page that was opened last: status, headers, body, and its address after redirects */
    public $status, $headers = array(), $body = '', $url = '';
    /** Addresses that redirects passed through */
    public $redirects = array();
    /** All pages opened by all visitors: address => status */
    public static $log = array();
    private $cookies;
    private $document;

    public function __construct($name, $origin) {
        $this->name = $name;
        $this->origin = rtrim($origin, '/');
        $this->cookies = tempnam(sys_get_temp_dir(), 'visitor');
        register_shutdown_function(function () { @unlink($this->cookies); });
    }

    /** Opens a page. */
    public function open($path, $expectedStatus = 200) {
        return $this->request('GET', $path, null, $expectedStatus);
    }

    /** Sends data without a form, as scripts of the network do. */
    public function post($path, array $data = array(), $expectedStatus = 200, $headers = array()) {
        return $this->request('POST', $path, $data, $expectedStatus, $headers);
    }

    public function request($method, $path, $data = null, $expectedStatus = 200, $headers = array()) {
        $from = $this->url;
        $url = $this->absolute($path);
        $this->redirects = array();
        for ($i = 0; ; $i++) {
            $this->send($method, $url, $data, $headers);
            self::$log[$method . ' ' . $url] = $this->status;
            if (! in_array($this->status, array(301, 302, 303, 307, 308))) { break; }
            if ($i === 8) { throw new RuntimeException("$this->name: too many redirects at $url"); }
            $this->redirects[] = $url;
            $url = $this->absolute($this->headers['location']);
            if ($this->status < 307) { $method = 'GET'; $data = null; }
        }
        $this->url = $url;
        $this->document = null;
        $this->check($expectedStatus, "$method $path" . ($from ? " (after $from)" : ''));
        return $this;
    }

    private function send($method, $url, $data, $headers) {
        $curl = curl_init($url);
        $this->headers = array();
        curl_setopt_array($curl, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_COOKIEJAR => $this->cookies,
            CURLOPT_COOKIEFILE => $this->cookies,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_PROXY => '',
            CURLOPT_PATH_AS_IS => true,
            CURLOPT_ENCODING => '',
            CURLOPT_USERAGENT => 'Mozilla/5.0 (test visitor)',
            CURLOPT_HTTPHEADER => array_merge(preg_grep('/^Accept:/i', $headers) ? array() : array('Accept: text/html,*/*'), array('Accept-Language: en-US'), $method === 'GET' ? array() : array('Origin: ' . $this->origin), $headers),
            CURLOPT_HEADERFUNCTION => function ($curl, $line) {
                if (strpos($line, ':')) { list($name, $value) = explode(':', $line, 2); $this->headers[strtolower(trim($name))] = trim($value); }
                return strlen($line);
            },
        ));
        if ($this->url) { curl_setopt($curl, CURLOPT_REFERER, $this->url); }
        if ($method !== 'GET') {
            curl_setopt($curl, CURLOPT_CUSTOMREQUEST, $method);
            $hasFile = is_array($data) && array_filter($data, function ($value) { return $value instanceof CURLFile; });
            curl_setopt($curl, CURLOPT_POSTFIELDS, is_array($data) && ! $hasFile ? self::query($data) : ($data ?? ''));
        }
        $body = curl_exec($curl);
        if ($body === false) { throw new RuntimeException("$this->name: no answer from $url: " . curl_error($curl)); }
        $this->body = $body;
        $this->status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        unset($curl); // writes the cookies
    }

    /** Encodes data whose keys are complete field names such as "tags[]", with several values if the value is an array. */
    private static function query(array $data) {
        $parts = array();
        foreach ($data as $name => $value) {
            foreach (is_array($value) ? $value : array($value) as $item) { $parts[] = rawurlencode($name) . '=' . rawurlencode((string) $item); }
        }
        return implode('&', $parts);
    }

    private function check($expectedStatus, $what) {
        if ($expectedStatus !== null && $this->status !== $expectedStatus) {
            throw new RuntimeException("$this->name: $what answered with status $this->status instead of $expectedStatus at $this->url\n" . self::excerpt($this->text(), 600));
        }
        if (preg_match('@(?:<b>)?(?:Fatal error|Parse error|Warning|Notice|Deprecated)(?:</b>)?: .{0,300} in (?:<b>)?/\S+\.php@s', $this->body, $match)) {
            throw new RuntimeException("$this->name: PHP message at $this->url: " . strip_tags($match[0]));
        }
    }

    public function document() {
        if (! $this->document) {
            $this->document = new DOMDocument();
            $before = libxml_use_internal_errors(true);
            $this->document->loadHTML('<?xml encoding="utf-8"?>' . ($this->body !== '' ? $this->body : '<p></p>'));
            libxml_clear_errors();
            libxml_use_internal_errors($before);
        }
        return new DOMXPath($this->document);
    }

    /** Returns the elements that an XPath expression finds. */
    public function find($expression) {
        return iterator_to_array($this->document()->query($expression));
    }

    /** Returns the readable text of the page. */
    public function text() {
        $html = preg_replace('@<(script|style|template)\b.*?</\1>@is', ' ', $this->body);
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(preg_replace('/<[^>]+>/', '$0 ', $html)), ENT_QUOTES, 'UTF-8')));
    }

    /** Fails unless the page shows the text. */
    public function sees($text) {
        if (mb_strpos($this->text(), $text) === false) { throw new RuntimeException("$this->name: “{$text}” is missing at $this->url\n" . self::excerpt($this->text(), 900)); }
        return $this;
    }

    public function doesNotSee($text) {
        if (mb_strpos($this->text(), $text) !== false) { throw new RuntimeException("$this->name: “{$text}” should not appear at $this->url"); }
        return $this;
    }

    /** Returns the address of the first link whose text or address contains the given words. */
    public function link($words) {
        foreach ($this->find('//a[@href]') as $link) {
            if (mb_stripos(trim($link->textContent), $words) !== false || strpos($link->getAttribute('href'), $words) !== false) { return $link->getAttribute('href'); }
        }
        throw new RuntimeException("$this->name: no link “{$words}” at $this->url\n" . self::excerpt($this->text(), 600));
    }

    public function follow($words, $expectedStatus = 200) {
        return $this->open($this->link($words), $expectedStatus);
    }

    /**
     * Fills in a form and sends it. Fields that are not mentioned keep the value they have in the page.
     *
     * @param string $which  part of the form's address, id or class, or the name of one of its fields
     * @param array $values  field name => value; CURLFile for a file, null leaves a box unchecked. Every field must exist
     * @param string|null $button  name of the button to press, if it matters; or name=value, if there are several with this name
     */
    public function submit($which, array $values = array(), $expectedStatus = 200, $button = null) {
        $form = $this->form($which);
        $data = $this->fields($form, $button);
        $known = $data + $this->names($form);
        foreach ($values as $name => $value) {
            if (! array_key_exists($name, $known)) { throw new RuntimeException("$this->name: the form “{$which}” at $this->url has no field “{$name}”, only " . implode(', ', array_keys($known))); }
            if ($value === null) { unset($data[$name]); } else { $data[$name] = $value; }
        }
        $isMultipart = strtolower($form->getAttribute('enctype')) === 'multipart/form-data';
        $hasFile = (bool) array_filter($data, function ($value) { return $value instanceof CURLFile; });
        if ($hasFile && ! $isMultipart) { throw new RuntimeException("$this->name: the form “{$which}” at $this->url cannot send files"); }
        $action = $form->getAttribute('action') !== '' ? $form->getAttribute('action') : $this->url;
        if (strtoupper($form->getAttribute('method')) !== 'POST') {
            return $this->open(preg_replace('/[?#].*/s', '', $this->absolute($action)) . '?' . self::query($data), $expectedStatus);
        }
        if ($isMultipart) {
            $flat = array();
            foreach ($data as $name => $value) {
                foreach (is_array($value) ? $value : array($value) as $i => $item) { $flat[is_array($value) ? preg_replace('/\[\]$/', "[$i]", $name) : $name] = $item; }
            }
            if (! $hasFile) { $flat += array('xn_test_padding' => ''); }
            return $this->request('POST', $action, $flat, $expectedStatus);
        }
        return $this->request('POST', $action, $data, $expectedStatus);
    }

    /**
     * Presses a button that belongs to the common form of the page, see XG_ActionHelper, and answers the question
     * that may follow with yes.
     *
     * @param string $words  part of the text, the title or the address of the button
     * @param array $values  what is entered into the button's form before
     */
    public function press($words, $expectedStatus = 200, array $values = array()) {
        $button = $this->button($words);
        $id = $button->getAttribute('form');
        $data = array();
        if ($id !== '') {
            $forms = $this->find('//form[@id="' . $id . '"]');
            if (! $forms) { throw new RuntimeException("$this->name: the button “{$words}” at $this->url belongs to a form that does not exist"); }
            $data = $this->fields($forms[0], null);
        }
        $data = $values + $data;
        if ($button->getAttribute('name') !== '') { $data[$button->getAttribute('name')] = $button->getAttribute('value'); }
        $this->request('POST', $button->getAttribute('formaction'), $data, $expectedStatus);
        if ($this->find('//form[@id="xg_question"]')) { $this->submit('xg_question', array(), $expectedStatus); }
        for ($i = 0; $i < 50 && $this->find('//form[@id="xg_progress"]'); $i++) { $this->submit('xg_progress', array(), $expectedStatus); }
        return $this;
    }

    /** Returns the first button with an address of its own whose text, title or address contains the given words. */
    public function button($words) {
        $buttons = $this->find('//button[@formaction]');
        foreach ($buttons as $button) {
            if (mb_stripos(trim($button->textContent), $words) !== false || mb_stripos($button->getAttribute('title'), $words) !== false
                    || strpos($button->getAttribute('formaction'), $words) !== false) { return $button; }
        }
        throw new RuntimeException("$this->name: no button “{$words}” at $this->url, only " . implode(', ', array_map(function ($button) { return trim($button->textContent); }, $buttons))
                . "\n" . self::excerpt($this->text(), 600));
    }

    /** Returns whether there is such a button, see button(). */
    public function hasButton($words) {
        try { $this->button($words); return true; } catch (RuntimeException $e) { return false; }
    }

    /** Returns the form that is meant, see submit(). */
    public function form($which) {
        $forms = $this->find('//form');
        foreach ($forms as $form) {
            foreach (array('action', 'id', 'name', 'class') as $attribute) {
                if (strpos($form->getAttribute($attribute), $which) !== false) { return $form; }
            }
        }
        foreach ($forms as $form) {
            if (array_key_exists($which, $this->names($form))) { return $form; }
        }
        throw new RuntimeException("$this->name: no form “{$which}” at $this->url; there are " . implode(', ', array_map(function ($form) { return $form->getAttribute('action') ?: '#' . $form->getAttribute('id'); }, $forms))
                . "\n" . self::excerpt($this->text(), 600));
    }

    /** Returns the values that the browser would send if the form were not changed. */
    private function fields(DOMElement $form, $button) {
        $data = array();
        $add = function ($name, $value) use (&$data) {
            if (substr($name, -2) === '[]') { $data[$name][] = $value; } else { $data[$name] = $value; }
        };
        foreach ($this->document()->query('.//input | .//select | .//textarea | .//button', $form) as $field) {
            $name = $field->getAttribute('name');
            if ($name === '' || $field->hasAttribute('disabled')) { continue; }
            $type = strtolower($field->getAttribute('type'));
            if ($field->nodeName === 'textarea') { $add($name, preg_replace('/^\r?\n/', '', $field->textContent)); }
            elseif ($field->nodeName === 'select') {
                $options = iterator_to_array($field->getElementsByTagName('option'));
                $chosen = array_filter($options, function ($option) { return $option->hasAttribute('selected'); });
                if (! $chosen && $options && ! $field->hasAttribute('multiple')) { $chosen = array(reset($options)); }
                foreach ($chosen as $option) { $add($name, $option->hasAttribute('value') ? $option->getAttribute('value') : trim($option->textContent)); }
            } elseif ($type === 'checkbox' || $type === 'radio') {
                if ($field->hasAttribute('checked')) { $add($name, $field->hasAttribute('value') ? $field->getAttribute('value') : 'on'); }
            } elseif ($type === 'submit' || $type === 'image' || $type === 'button' || $type === 'reset' || $field->nodeName === 'button') {
                if ($button === $name . '=' . $field->getAttribute('value') || ($button === $name && ! isset($data[$name]))) { $add($name, $field->getAttribute('value')); }
            } elseif ($type !== 'file') { $add($name, $field->getAttribute('value')); }
        }
        return $data;
    }

    /** Returns what the form of the page would send. */
    public function data($which) {
        return $this->fields($this->form($which), null);
    }

    /** Returns the names of all fields of the form as keys. */
    private function names(DOMElement $form) {
        $names = array();
        foreach ($this->document()->query('.//*[@name]', $form) as $field) {
            if (in_array($field->nodeName, array('input', 'select', 'textarea', 'button'))) { $names[$field->getAttribute('name')] = null; }
        }
        return $names;
    }

    /** Returns the form with the question that the page asks, or null if it asks nothing. */
    public function question() {
        $forms = $this->find('//form[contains(concat(" ", @class, " "), " ask ")]');
        return $forms ? $forms[0] : null;
    }

    /** Presses "Start" on the page with which a wizard begins. Where the first question is there already, nothing happens. */
    public function start() {
        $links = $this->question() ? array() : $this->find('//div[@class="begin"]//a[@data-walks][contains(@class, "main-button")]');
        return $links ? $this->open($links[0]->getAttribute('href'), null) : $this;
    }

    /** Returns the answers that are only to be pressed, value => whether it is so already. */
    public function ways() {
        $ways = array();
        foreach ($this->find('//form[contains(concat(" ", @class, " "), " ask ")]//button[contains(concat(" ", @class, " "), " way ")]') as $button) { $ways[$button->getAttribute('value')] = $button->getAttribute('aria-current') === 'true'; }
        return $ways;
    }

    /** Returns the questions that can be opened from here, name => address. */
    public function steps() {
        $steps = array();
        foreach ($this->find('//a[@data-walks="on"]') as $link) {
            parse_str((string) parse_url($link->getAttribute('href'), PHP_URL_QUERY), $query);
            if (isset($query['step'])) { $steps += array($query['step'] => $link->getAttribute('href')); }
        }
        return $steps;
    }

    /**
     * Goes through a wizard as a browser without scripts does it: one question after the other, then everything that is not asked
     * by itself, then the last button. It stops where an answer is refused; the status says so then.
     *
     * @param callable $answer  (name of the question) => what is entered, name => value; null to pass it by
     * @param array $headers  for what is sent at the end
     * @return array  what has been sent, name of the question => what was entered
     */
    public function walk(callable $answer, array $headers = array()) {
        $sent = $done = array();
        $this->start();
        for ($i = 0; $i < 200; $i++) {
            $form = $this->question();
            $known = $form ? $this->fields($form, null) : array();
            $step = $form ? $known['_step'] : '';
            $open = array_diff_key($this->steps(), $done, array($step => 1));
            if ($form && ! isset($done[$step])) {
                // A password is never kept, so it can be asked again
                if (! $this->find('//form[contains(concat(" ", @class, " "), " ask ")]//input[@type="password"]')) { $done[$step] = true; }
                $entries = $answer($step);
                if ($entries === null) {
                    $back = $this->find('//form[contains(concat(" ", @class, " "), " ask ")]//a[contains(@class, "button")][@data-walks]');
                    if (! $back) { return $sent; }
                    $this->open($back[0]->getAttribute('href'), null);
                    continue;
                }
                $isLast = ! empty($known['_done']);
                // Before the last button, everything that can be said besides
                foreach ($this->find('//form[contains(concat(" ", @class, " "), " ask ")]//button[@name="_then"]') as $button) {
                    if (! isset($done[$button->getAttribute('value')])) { $entries['_then'] = $button->getAttribute('value'); $isLast = false; break; }
                }
                $this->post($form->getAttribute('action'), self::flat($entries + (isset($entries['_step']) ? array() : $known)), null, $isLast ? $headers : array());
                $sent[$step] = $entries;
                if ($this->status !== 200 || $isLast) { return $sent; }
            } elseif ($open) {
                $name = key($open);
                $this->open($open[$name], null);
                if (! $this->question() || $this->data('_step')['_step'] !== $name) { $done[$name] = true; } // it does not apply any more
            } else { break; }
        }
        if ($this->find('//form[contains(@class, "ask-done")]')) {
            $form = $this->form('ask-done');
            $this->post($form->getAttribute('action'), $this->fields($form, null), null, $headers);
        }
        return $sent;
    }

    /**
     * Goes through a wizard with these answers, see walk(). What is not mentioned is left out.
     *
     * @param array $values  name of the question => the answer, or all entries that belong to it, name => value
     */
    public function answers(array $values, $expectedStatus = 200) {
        $this->walk(function ($step) use ($values) {
            if (! array_key_exists($step, $values)) { return $this->find('//form[contains(concat(" ", @class, " "), " ask ")]//button[@name="_empty"]') ? array('_empty' => '1') : null; }
            return is_array($values[$step]) ? $values[$step] : array($step => $values[$step]);
        });
        $this->check($expectedStatus, 'the wizard');
        return $this;
    }

    /** Returns values as they are sent in several parts: name[] => [a, b] becomes name[0] => a, name[1] => b. */
    public static function flat(array $data) {
        $flat = array();
        foreach ($data as $name => $value) {
            foreach (is_array($value) ? $value : array($value) as $i => $item) { $flat[is_array($value) ? preg_replace('/\[\]$/', "[$i]", $name) : $name] = $item; }
        }
        return $flat;
    }

    /** Returns the decoded JSON of an answer. */
    public function json() {
        $data = json_decode(preg_replace('@^/\*|\*/$@', '', trim($this->body)), true);
        if (! is_array($data)) { throw new RuntimeException("$this->name: no JSON at $this->url: " . substr($this->body, 0, 300)); }
        return $data;
    }

    public function absolute($path) {
        if (preg_match('@^https?://@', $path)) { return $path; }
        if ($path !== '' && $path[0] === '?') { return preg_replace('/[?#].*/s', '', $this->url) . $path; }
        if ($path !== '' && $path[0] !== '/') { return preg_replace('@[^/]*$@', '', preg_replace('/[?#].*/s', '', $this->url)) . $path; }
        return $this->origin . $path;
    }

    public static function excerpt($text, $length) {
        return mb_strlen($text) > $length ? mb_substr($text, 0, $length) . '…' : $text;
    }
}
