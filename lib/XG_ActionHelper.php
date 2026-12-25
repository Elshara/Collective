<?php

/**
 * Buttons that change something: delete, follow, approve, feature, add as a friend.
 *
 * Each is an ordinary submit button, so it works in every browser, with and without JavaScript. All of them belong to one
 * empty form at the end of the page (see form()). That way they may stand anywhere, even in the middle of another form.
 *
 * Many actions of the program were written for scripts: they answer with JSON, and actions for many items deal with a few
 * of them and expect to be called again. With the option "back" the network itself does what the script did: it repeats
 * the action until everything is done, and then sends the browser to the given page.
 */
class XG_ActionHelper {

    /** ID of the form that the buttons belong to. */
    const FORM = 'xg_post';

    /** For how many seconds an action is repeated before the browser is asked to go on. Web hosts stop programs after 30 seconds. */
    const SECONDS = 8;

    /** How often an action is repeated at most. */
    const MAX_ROUNDS = 5000;

    /**
     * Returns a button that sends a POST request.
     *
     * @param $url string  the address of the action, or null for that of the form
     * @param $labelHtml string  HTML for the text of the button
     * @param $options array  (all optional)
     *         class: style classes, e.g., "desc delete" (looks like a link with an icon) or "button";
     *         form: ID of the form whose fields to send, e.g., the boxes that people have checked;
     *         needsChoice: what to say if none of the boxes of that form is checked;
     *         confirm: a question that has to be answered first;
     *         notice: what to say on the next page when it is done (needs "back");
     *         back: the page to go to if the action answers with JSON, or true for the current page;
     *         part: the name of the part of the page that changes. Elements with the attribute data-part="name" are then
     *                 exchanged without loading the whole page, if the browser runs scripts;
     *         title: explanation that appears at the mouse pointer;
     *         label: complete name of the button for screen readers, if the text says too little;
     *         name, value: a field to send along
     * @return string  HTML
     */
    public static function button($url, $labelHtml, $options = array()) {
        $class = $options['class'] ?? '';
        $attributes = array('type' => 'submit', 'form' => $options['form'] ?? self::FORM, 'class' => preg_match('/\bbutton\b/', $class) ? $class : trim("xg_action $class"));
        if ($url !== null) { $attributes['formaction'] = self::url($url, $options); } else { $attributes['data-confirm'] = $options['confirm'] ?? ''; }
        $attributes = array_filter($attributes, 'strlen');
        foreach (array('title' => 'title', 'label' => 'aria-label', 'part' => 'data-update', 'name' => 'name', 'value' => 'value', 'needsChoice' => 'data-needs-choice') as $option => $attribute) {
            if (isset($options[$option]) && $options[$option] !== '') { $attributes[$attribute] = $options[$option]; }
        }
        $html = '';
        foreach ($attributes as $name => $value) { $html .= " $name=\"" . xnhtmlentities($value) . '"'; }
        return "<button$html>$labelHtml</button>";
    }

    /**
     * Returns a button for the people whose boxes are checked in a table of members (form "xg_member_form").
     *
     * @param $operation string  what to send as "operation", or null for nothing
     * @param $labelHtml string  HTML for the text of the button
     * @param $options array  url: the address of the action if it is not that of the form; and those of button()
     * @return string  HTML
     */
    public static function choiceButton($operation, $labelHtml, $options = array()) {
        return self::button($options['url'] ?? null, $labelHtml, $options + array('form' => 'xg_member_form', 'class' => 'button', 'needsChoice' => xg_text('PLEASE_SELECT_A_MEMBER'),
                'name' => $operation === null ? null : 'operation', 'value' => $operation));
    }

    /**
     * Returns the address for a form or button whose action answers with JSON, or that asks a question first.
     *
     * @param $url string  the address of the action
     * @param $options array  back, confirm, notice; see button()
     * @return string  the address, not encoded for HTML
     */
    public static function url($url, $options) {
        $parameters = array();
        $back = $options['back'] ?? null;
        if ($back) {
            $back = $back === true ? XG_HttpHelper::currentUrl() : $back;
            $parameters['xg_back'] = strpos($back, xg_origin() . '/') === 0 ? substr($back, strlen(xg_origin())) : $back;
            if (($options['notice'] ?? '') !== '') { $parameters['xg_notice'] = $options['notice']; }
        }
        if (($options['confirm'] ?? '') !== '') { $parameters['xg_ask'] = $options['confirm']; }
        return $parameters ? XG_HttpHelper::addParameters($url, $parameters) : $url;
    }

    /**
     * Returns the form that the buttons belong to, for the end of the page.
     *
     * @return string  HTML
     */
    public static function form() {
        return '<form id="' . self::FORM . '" method="post" hidden></form>';
    }

    /**
     * Returns a small form that opens when its title is clicked.
     *
     * @param $url string  the address of the action
     * @param $titleHtml string  HTML of the title
     * @param $fieldsHtml string  HTML of the fields
     * @param $options array  (all optional) class: style classes of the title; submit: text of the button; part: see button();
     *         and those of url()
     * @return string  HTML
     */
    public static function popupForm($url, $titleHtml, $fieldsHtml, $options = array()) {
        return '<details class="xg_popup"><summary class="' . xnhtmlentities($options['class'] ?? '') . '">' . $titleHtml . '</summary>'
                . '<form method="post" action="' . xnhtmlentities(self::url($url, $options)) . '"' . (isset($options['part']) ? ' data-update="' . xnhtmlentities($options['part']) . '"' : '') . '>'
                . $fieldsHtml . '<p class="buttongroup"><button type="submit" class="button button-primary">' . xnhtmlentities($options['submit'] ?? xg_text('SAVE')) . '</button></p></form></details>';
    }

    /**
     * Returns a small form for tags that opens when its title is clicked.
     *
     * @param $url string  the address of an action that takes the POST parameter "tags" and answers with JSON
     * @param $tags string  the present tags, separated by commas
     * @param $part string  the name of the part of the page with the tags, or null to load the whole page
     * @return string  HTML
     */
    public static function tagForm($url, $tags, $part = null) {
        $id = 'tags_' . substr(md5($url), 0, 8);
        $hasTags = trim((string) $tags) !== '';
        return self::popupForm($url, xg_html($hasTags ? 'EDIT_YOUR_TAGS' : 'ADD_TAGS'),
                '<p><label for="' . $id . '">' . xg_html('TAGS') . '</label><br><input type="text" class="textfield" id="' . $id . '" name="tags" size="30" maxlength="200" value="' . xnhtmlentities($tags) . '"></p>'
                . '<p><small>' . xg_html('SEPARATE_TAGS_WITH_COMMAS') . '</small></p>',
                array('class' => 'desc ' . ($hasTags ? 'edit' : 'add'), 'back' => true, 'part' => $part));
    }

    /**
     * Returns a small form for a message to many people that opens when its title is clicked.
     *
     * @param $url string  the address of an action that takes the POST parameters "subject" and "body"
     * @param $titleHtml string  HTML of the title
     * @param $notice string  what to say after the message has been sent
     * @param $fieldsHtml string  HTML of other fields in place of those for subject and text
     * @return string  HTML
     */
    public static function broadcastForm($url, $titleHtml, $notice, $fieldsHtml = null) {
        $id = 'message_' . substr(md5($url), 0, 8);
        return self::popupForm($url, $titleHtml, $fieldsHtml ??
                '<p><label for="' . $id . '_subject">' . xg_html('SUBJECT') . '</label><br><input type="text" class="textfield" id="' . $id . '_subject" name="subject" required maxlength="200" size="30"></p>'
                . '<p><label for="' . $id . '_body">' . xg_html('MESSAGE') . '</label><br><textarea class="textfield" id="' . $id . '_body" name="body" required maxlength="2000" rows="6" cols="30"></textarea></p>',
                array('class' => 'desc sendmessage', 'submit' => xg_text('SEND'), 'back' => true, 'notice' => $notice));
    }

    /**
     * Shows a message at the top of the next page that the current person opens.
     *
     * @param $text string  the message
     */
    public static function notice($text) {
        self::setNoticeCookie(mb_substr($text, 0, 300), time() + 300);
    }

    /**
     * Returns the message for the current page, and forgets it.
     *
     * @return string  HTML
     */
    public static function noticeHtml() {
        $text = $_COOKIE['xg_notice'] ?? '';
        // Pages for signed-out people are kept for everybody; a message must not get into them
        if (! is_string($text) || $text === '' || ! XN_Profile::current()->isLoggedIn()) { return ''; }
        self::setNoticeCookie('', 1);
        unset($_COOKIE['xg_notice']);
        return '<div class="success xg_notice" role="status"><p>' . xnhtmlentities($text) . '</p></div>';
    }

    private static function setNoticeCookie($text, $expires) {
        if (headers_sent()) { return; }
        setcookie('xg_notice', $text, array('expires' => $expires, 'path' => '/', 'secure' => Collective_Request::isSecure(), 'httponly' => true, 'samesite' => 'Lax'));
    }

    // Performing ------------------------------------------------------------------------------------

    /** Returns whether the current request comes from a button with the option "back" or "confirm". */
    public static function isWanted() {
        return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && (isset($_GET['xg_back']) || isset($_GET['xg_ask']));
    }

    /**
     * Performs the action of a button.
     *
     * @param $widget W_BaseWidget  the widget of the action
     * @param $controller string  name of the controller
     * @param $action string  name of the action
     */
    public static function perform($widget, $controller, $action) {
        $back = is_string($_GET['xg_back'] ?? null) ? Collective_Request::ownAddress($_GET['xg_back']) : null;
        if (is_string($_GET['xg_ask'] ?? null) && empty($_POST['xg_sure'])) {
            return self::show('question', array($_GET['xg_ask'], $back ?: self::previousPage()));
        }
        $notice = is_string($_GET['xg_notice'] ?? null) ? $_GET['xg_notice'] : '';
        unset($_GET['xg_back'], $_GET['xg_ask'], $_GET['xg_notice'], $_POST['xg_sure'], $_REQUEST['xg_back'], $_REQUEST['xg_ask'], $_REQUEST['xg_notice'], $_REQUEST['xg_sure']);
        if ($back === null) { return $widget->dispatch($controller, $action); }

        $requestUri = $_SERVER['REQUEST_URI'];
        $_SERVER['REQUEST_URI'] = preg_replace('@^https?://[^/]*@i', '', $back); // where to go after signing in
        $end = microtime(true) + self::SECONDS;
        $round = max(0, (int) ($_POST['counter'] ?? 0));
        do {
            $_GET['xn_out'] = $_REQUEST['xn_out'] = 'json';
            $_POST['counter'] = $_REQUEST['counter'] = (string) $round++;
            $answer = json_decode(trim(Collective_Output::capture(static function () use ($widget, $controller, $action) { $widget->dispatch($controller, $action); }), "() \r\n"), true);
            $answer = is_array($answer) ? $answer : array();
            $problem = (string) ($answer['errorMessage'] ?? '');
            $isComplete = empty($answer['contentRemaining']) || $problem !== '' || $round > self::MAX_ROUNDS;
        } while (! $isComplete && microtime(true) < $end);
        unset($_GET['xn_out'], $_REQUEST['xn_out']);
        header_remove('Content-Type');

        if ($problem !== '') { return self::show('message', array($problem, $back)); }
        if (! $isComplete) {
            $_SERVER['REQUEST_URI'] = $requestUri;
            return self::show('progress', array($round));
        }
        if ($notice === '' && is_string($answer['message'] ?? null)) { $notice = html_entity_decode(strip_tags($answer['message']), ENT_QUOTES, 'UTF-8'); }
        if ($notice !== '') { self::notice($notice); }
        header('Location: ' . str_replace(array("\r", "\n"), '', $back), true, 303);
    }

    /** Shows one of the pages of Index_ErrorController in place of the action. */
    private static function show($action, array $arguments) {
        header('Content-Type: text/html; charset=utf-8');
        W_Cache::getWidget('main')->dispatch('error', $action, $arguments);
    }

    /** Returns the page with the button, for the link "Cancel". */
    private static function previousPage() {
        return Collective_Request::ownAddress($_SERVER['HTTP_REFERER'] ?? '') ?: '/';
    }

    /**
     * Returns the fields of the current POST request as hidden fields, to send them once more.
     *
     * @param $without array  names of fields to leave out
     * @return string  HTML
     */
    public static function hiddenFields($without = array()) {
        $html = '';
        $add = static function ($name, $value) use (&$add, &$html) {
            if (is_array($value)) {
                foreach ($value as $key => $item) { $add($name . '[' . $key . ']', $item); }
            } else {
                $html .= '<input type="hidden" name="' . xnhtmlentities($name) . '" value="' . xnhtmlentities($value) . '">';
            }
        };
        foreach ($_POST as $name => $value) {
            if (! in_array($name, $without, true)) { $add($name, $value); }
        }
        return $html;
    }
}
