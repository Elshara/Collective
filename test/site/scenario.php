<?php
/**
 * What happens on the test network. Every public method is one part; the order matters, because later parts
 * use what earlier ones have made.
 */
class Scenario {

    private $url, $email, $password;
    /** The owner, two members, and somebody who has not signed in */
    public $olivia, $ada, $ben, $guest;
    /** Addresses of things that were made: name => address */
    public $made = array();
    private $run;
    /** The network's error log and the file with its e-mails, if they can be read here */
    private $log, $mails;
    private $logPosition = 0;

    const PASSWORD = 'violets and roses';

    /** Parts that others cannot do without */
    const NEEDED = array('launch', 'members');

    public function __construct($url, $email, $password, $log = null, $mails = null) {
        $this->log = $log;
        $this->mails = $mails;
        $this->logPosition = $log && is_file($log) ? filesize($log) : 0;
        $this->url = $url;
        $this->email = $email;
        $this->password = $password;
        $this->run = substr(md5(uniqid('', true)), 0, 5);
        foreach (array('olivia' => 'Olivia', 'ada' => 'Ada', 'ben' => 'Ben', 'guest' => 'Guest') as $property => $name) { $this->$property = new Visitor($name, $url); }
    }

    /** Runs the parts and returns the number of failures. */
    public function run($only = null) {
        $failures = 0;
        foreach ((new ReflectionClass($this))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            $name = $method->getName();
            if (in_array($name, array('__construct', 'run'), true)) { continue; }
            if ($only && ! in_array($name, $only) && ! in_array($name, self::NEEDED)) { continue; }
            $start = microtime(true);
            try {
                $this->$name();
                $seconds = microtime(true) - $start;
                if ($problems = $this->newProblems()) { throw new RuntimeException("works, but the error log has new entries:\n" . $problems); }
                printf("ok     %-16s %.1f s\n", $name, $seconds);
            } catch (Throwable $e) {
                $failures++;
                if ($problems = $this->newProblems()) { $e = new RuntimeException($e->getMessage() . "\nError log:\n" . $problems, 0, $e); }
                printf("FAILED %-16s %s\n       %s:%d\n", $name, str_replace("\n", "\n       ", $e->getMessage()), basename($e->getTrace()[0]['file'] ?? $e->getFile()), $this->line($e));
                if (in_array($name, self::NEEDED)) { echo "       The other parts need this one.\n"; break; }
            }
        }
        return $failures;
    }

    /** Returns the line of this file where something went wrong. */
    private function line(Throwable $e) {
        if ($e->getFile() === __FILE__) { return $e->getLine(); }
        foreach ($e->getTrace() as $frame) { if (($frame['file'] ?? '') === __FILE__) { return $frame['line']; } }
        return $e->getLine();
    }

    /** Returns what has been added to the error log. A part of a page can fail without the page failing. */
    private function newProblems() {
        clearstatcache();
        if (! $this->log || ! is_file($this->log)) { return ''; }
        $text = (string) file_get_contents($this->log, false, null, $this->logPosition);
        $this->logPosition += strlen($text);
        return trim(self::shorten($text));
    }

    private static function shorten($text) {
        $lines = array();
        foreach (explode("\n", $text) as $line) {
            if (preg_match('/^#(\d+) /', $line, $match) && $match[1] > 5) { continue; }
            $lines[] = mb_substr(str_replace(dirname(__DIR__, 2) . '/', '', $line), 0, 400);
        }
        return implode("\n", array_slice($lines, 0, 60));
    }

    /** Waits for an e-mail to the given address whose subject contains the given words, and returns it: to, subject, headers, text, html. */
    private function mail($to, $words) {
        if (! $this->mails) { return null; }
        $found = null;
        $this->eventually("The e-mail “{$words}” to $to", function () use ($to, $words, &$found) {
            foreach (is_file($this->mails) ? file($this->mails) : array() as $line) {
                $mail = json_decode($line, true);
                if (strpos($mail['to'], $to) !== false && mb_stripos($mail['subject'], $words) !== false) { $found = $mail; }
            }
            return $found !== null;
        });
        return $found + self::parts($found);
    }

    /** Returns the text and the HTML of an e-mail. */
    private static function parts(array $mail) {
        if (! preg_match('/boundary="?([^";\s]+)/', implode("\n", (array) $mail['headers']), $match)) { return array('text' => $mail['body'], 'html' => ''); }
        $parts = array('text' => '', 'html' => '');
        foreach (explode('--' . $match[1], $mail['body']) as $part) {
            list($headers, $body) = explode("\n\n", str_replace("\r\n", "\n", ltrim($part)), 2) + array('', '');
            if (stripos($headers, 'quoted-printable') !== false) { $body = quoted_printable_decode($body); }
            if (stripos($headers, 'base64') !== false) { $body = base64_decode($body); }
            foreach (array('text' => 'text/plain', 'html' => 'text/html') as $name => $type) { if (stripos($headers, $type) !== false) { $parts[$name] = $body; } }
        }
        return $parts;
    }

    private function same($expected, $actual, $what) {
        if ($expected !== $actual) { throw new RuntimeException("$what: expected " . var_export($expected, true) . ' but got ' . var_export($actual, true)); }
    }

    private function ok($condition, $what) {
        if (! $condition) { throw new RuntimeException($what); }
    }

    /** Tries something until it is true, because e-mails and counts are updated in the background. */
    private function eventually($what, callable $condition) {
        for ($i = 0; $i < 20; $i++) {
            if ($condition()) { return; }
            usleep(500000);
        }
        throw new RuntimeException("$what did not happen within 10 seconds");
    }

    /** Makes a picture that looks different for every title. */
    private function picture($title, $type = 'jpeg', $width = 1200, $height = 800) {
        $image = imagecreatetruecolor($width, $height);
        mt_srand(crc32($title));
        $sky = array(mt_rand(120, 200), mt_rand(170, 220), mt_rand(200, 245));
        for ($y = 0; $y < $height; $y++) {
            $part = $y / $height;
            imageline($image, 0, $y, $width, $y, imagecolorallocate($image, (int) ($sky[0] + (60 - $sky[0]) * $part), (int) ($sky[1] + (120 - $sky[1]) * $part), (int) ($sky[2] + (60 - $sky[2]) * $part)));
        }
        for ($i = 0; $i < 26; $i++) {
            $x = mt_rand(0, $width);
            $y = mt_rand((int) ($height * .45), $height);
            $size = mt_rand((int) ($height * .06), (int) ($height * .16));
            $petals = imagecolorallocate($image, mt_rand(180, 255), mt_rand(60, 200), mt_rand(80, 220));
            imagefilledrectangle($image, $x - 3, $y, $x + 3, $height, imagecolorallocate($image, 40, 100, 50));
            for ($angle = 0; $angle < 360; $angle += 60) { imagefilledellipse($image, (int) ($x + cos(deg2rad($angle)) * $size * .45), (int) ($y + sin(deg2rad($angle)) * $size * .45), (int) ($size * .6), (int) ($size * .6), $petals); }
            imagefilledellipse($image, $x, $y, (int) ($size * .5), (int) ($size * .5), imagecolorallocate($image, 250, 210, 60));
        }
        mt_srand();
        $path = tempnam(sys_get_temp_dir(), 'picture');
        call_user_func("image$type", $image, $path);
        register_shutdown_function(function () use ($path) { @unlink($path); });
        return new CURLFile($path, "image/$type", strtolower(str_replace(' ', '-', $title)) . '.' . ($type === 'jpeg' ? 'jpg' : $type));
    }

    private function file($name, $type) {
        return new CURLFile(__DIR__ . "/files/$name", $type, $name);
    }

    /** Works out the value that a script on the sign-up page puts into the form. */
    private static function captcha($token) {
        $hash = 2166136261;
        for ($round = 0; $round < 40; $round++) {
            for ($i = 0; $i < strlen($token); $i++) { $hash = (($hash ^ ord($token[$i])) * 16777619) & 0xffffffff; }
        }
        return (string) $hash;
    }

    // Parts ---------------------------------------------------------------------------------------

    /** The owner signs in and, if the network is new, goes through the steps before it opens. */
    public function launch() {
        $this->olivia->open('/sign-in')->submit('doSignIn', array('emailAddress' => $this->email, 'password' => $this->password));
        if (strpos($this->olivia->url, 'appProfile') === false) { $this->olivia->open('/')->doesNotSee('Sign In'); return; }
        $this->guest->open('/');
        $this->olivia->submit('profile_form', array('name' => 'Garden Friends', 'tagline' => 'Grow together', 'description' => 'A friendly place for people who love plants',
                'tags' => 'garden, plants, flowers', 'icon' => $this->picture('Garden Friends', 'png', 600, 600)), 200, 'next=step');
        $this->ok(strpos($this->olivia->url, 'feature/add'), 'The second step is not the features');
        $this->olivia->submit('xg_features_form', array('features[notes]' => 'Y'), 200, 'next=step');
        $this->ok(strpos($this->olivia->url, 'appearance/edit'), 'The third step is not the appearance');
        $this->olivia->submit('xg_appearance', array('siteLinkColor' => '#0b6b52'), 200, 'next=launch');
        $this->same('/', parse_url($this->olivia->url, PHP_URL_PATH), 'Address after the launch');
        $this->olivia->sees('Garden Friends')->sees('Grow together');
        $this->guest->open('/')->sees('Garden Friends')->doesNotSee('Launch');
    }

    /** People sign up and fill in their profiles. */
    public function members() {
        $this->join(array('Ada Moss' => $this->ada, 'Ben Fern' => $this->ben));
        $this->guest->open('/members')->sees('Ada Moss')->sees('Ben Fern');
        $this->made['Ada'] = $this->guest->link('Ada Moss');
        $this->made['Ben'] = $this->guest->link('Ben Fern');
        $this->guest->open($this->made['Ada'])->sees('Ada Moss');
    }

    /** @param $people array  name => person */
    private function join(array $people) {
        foreach ($people as $person) { $person->open('/sign-up'); }
        sleep(3); // people need some time to fill in a form
        foreach ($people as $name => $person) {
            $token = $person->data('doSignUp')['captchaToken'];
            $person->submit('doSignUp', array('emailAddress' => strtolower(strtok($name, ' ')) . "-$this->run@example.com", 'password' => self::PASSWORD, 'passwordConfirmation' => self::PASSWORD,
                    'birthdateMonth' => '4', 'birthdateDay' => '12', 'birthdateYear' => '1988', 'tosAgree' => 'true', 'captchaValue' => self::captcha($token)));
            $person->submit('createProfile', array('fullName' => $name, 'photo' => $this->picture($name, 'jpeg', 500, 500), 'location' => 'Greenfield', 'country' => 'GB'));
            $person->open('/')->sees($name);
        }
    }
    public function photos() {
        $this->ada->open('/photo/photo/new')->submit('add_photos_form', array('photo01' => $this->picture('Red Tulips'), 'photo02' => $this->picture('Blue Asters', 'png', 900, 1200), 'photo03' => $this->picture('White Lilies', 'webp', 2000, 1100)));
        $names = array_keys($this->ada->form('updateMultiple') ? $this->fieldsOf($this->ada, 'updateMultiple') : array());
        $values = array();
        foreach ($names as $name) {
            if (preg_match('/^photo-\d+-title$|-title$/', $name)) { $values[$name] = array('Red Tulips', 'Blue Asters', 'White Lilies')[count($values)] ?? 'Photo'; }
        }
        $this->ada->submit('updateMultiple', $values);
        $this->guest->open('/photo')->sees('Red Tulips');
        $this->guest->follow('Red Tulips')->sees('Ada Moss');
        $this->made['photo'] = $this->guest->url;
        $this->ok($this->guest->find('//meta[@property="og:image"]'), 'The page of a photo has no picture for previews');
        $picture = $this->guest->find('//div[contains(@class, "xg_module")]//img[contains(@src, "/files/")]')[0]->getAttribute('src');
        $this->guest->open($picture);
        $this->ok(strpos($this->guest->headers['content-type'], 'image/') === 0, 'The photo is not a picture');
        $this->ben->open($this->made['photo'])->submit('comment', array('comment' => 'What a lovely colour!'));
        $this->guest->open($this->made['photo'])->sees('What a lovely colour!');
    }

    private function fieldsOf(Visitor $person, $form) {
        $names = array();
        foreach ($person->document()->query('.//*[@name]', $person->form($form)) as $field) { $names[$field->getAttribute('name')] = true; }
        return $names;
    }

    public function videos() {
        $this->ben->open('/video/video/new')->submit('add_video_form', array('file' => $this->file('clip.mp4', 'video/mp4')));
        $this->ben->submit('video/update', array('title' => 'Bees in the Lavender', 'description' => 'Filmed this morning.', 'tags' => 'bees', 'picture' => $this->picture('Bees', 'jpeg', 1280, 720)));
        $this->made['video'] = $this->ben->url;
        $this->guest->open('/video')->sees('Bees in the Lavender');
        $page = $this->guest->open($this->made['video'])->sees('Filmed this morning.')->document();
        $source = $page->query('//video/source');
        $this->ok($source->length === 1, 'The page of the video has no player');
        $this->guest->open($source[0]->getAttribute('src'));
        $this->same('video/mp4', $this->guest->headers['content-type'], 'type of the video file');
        $this->ada->open($this->made['video'])->submit('comment/create', array('comment' => 'So peaceful.'));
        $this->guest->open($this->made['video'])->sees('So peaceful.');
    }

    public function music() {
        $this->ada->open('/music/track/new')->submit('add_tracks_form', array('track_01' => $this->file('song.mp3', 'audio/mpeg')));
    }

    public function forum() {
        $this->ada->open('/forum/topic/new')->submit('add_topic_form', array('title' => 'How do you keep slugs away?', 'description' => "They eat all my lettuce.\n\nI have tried <b>coffee grounds</b> and beer traps.", 'tags' => 'slugs, "raised beds"', 'file1' => $this->picture('Eaten Lettuce', 'jpeg', 640, 480)));
        $this->ada->sees('How do you keep slugs away?')->sees('coffee grounds');
        $this->made['topic'] = $this->ada->url;
        $this->ben->open($this->made['topic'])->submit('comment/create', array('description' => 'Copper tape around the beds works for me.'));
        $this->guest->open($this->made['topic'])->sees('Copper tape around the beds');
        $this->guest->open('/forum')->sees('How do you keep slugs away?');
    }

    public function blog() {
        $this->ada->open('/profiles/blog/new')->submit('post_form', array('post_title' => 'My first compost heap', 'post_body' => "Three months later it is <strong>ready</strong>.\n\nHere is how I made it.", 'tags' => 'compost'), 200, 'post_action_publish');
        $this->ada->sees('My first compost heap');
        $this->made['post'] = $this->ada->url;
        $this->ben->open($this->made['post'])->submit('createForBlogPost', array('comment' => 'Thank you, very useful!'));
        $this->guest->open($this->made['post'])->sees('Thank you, very useful!');
    }

    public function events() {
        $start = strtotime('+20 days');
        $this->ben->open('/events/event/new')->submit('event_form', array('title' => 'Seed Swap', 'description' => 'Bring your spare seeds.', 'type' => 'meeting', 'location' => 'Village Hall', 'city' => 'Greenfield',
                'startM' => date('n', $start), 'startD' => date('j', $start), 'startY' => date('Y', $start), 'startH' => '7', 'startI' => '00', 'startR' => 'pm'));
        $this->ben->sees('Seed Swap');
        $this->made['event'] = $this->ben->url;
        $this->guest->open('/events')->sees('Seed Swap');
        $this->guest->follow('Seed Swap')->sees('Village Hall');
        $this->made['event'] = $this->guest->url;
        $this->ada->open($this->made['event'])->submit('rsvp', array('rsvp' => 'attending'));
    }

    public function groups() {
        $this->ada->open('/groups/group/new')->submit('add_group_form', array('title' => 'Balcony Gardeners', 'description' => 'Small spaces, big harvests', 'url' => "balcony$this->run"));
        $this->guest->open('/groups')->sees('Balcony Gardeners');
        $this->guest->follow('Balcony Gardeners')->sees('Small spaces, big harvests');
        $this->made['group'] = $this->guest->url;
        $this->ben->open($this->made['group']);
    }

    public function notes() {
        $this->olivia->open('/notes');
    }

    public function friends() {
        $this->ben->open($this->made['Ada']);
    }

    public function messages() {
        $this->ada->open('/profiles/message/listInbox');
    }

    public function search() {
        $this->guest->open('/search?q=slugs')->sees('How do you keep slugs away?');
    }

    /** The owner puts every kind of box on the main page, and tries all of their settings. */
    public function boxes() {
        $this->olivia->open('/main/feature/add');
        $data = $this->olivia->data('xg_features_form');
        foreach ($data['items[]'] as $i => $item) { if ($data['places[]'][$i] === 'none') { $data['places[]'][$i] = in_array('center', $this->placesOf($i)) ? 'center' : 'right'; } }
        $this->olivia->submit('xg_features_form', array('places[]' => $data['places[]']));
        $this->olivia->open('/');
        $boxes = $this->tryBoxes($this->olivia, '/');
        foreach (array('membersSetValues', 'events/', 'groups/', 'activity/', 'photo/', 'forum/', 'blogpostsSetValues', 'video/', 'music/', 'notes/', 'html/', 'feed/') as $box) {
            $this->ok((bool) preg_grep('@' . $box . '@', $boxes), "The main page has no settings for the box $box, only for " . implode(', ', $boxes));
        }
        $this->olivia->submit('html/embed/setValues', array('title' => 'Welcome', 'html' => 'Come <b>in</b>!<script>alert(1)</script>'));
        $this->guest->open('/')->sees('Welcome');
        $this->ok(strpos($this->guest->body, 'Come <b>in</b>!') !== false, 'The text of the text box is not on the page');
        $this->ok(strpos($this->guest->body, 'alert(1)') === false, 'A script of the text box is on the page');
        $this->ada->open('/')->doesNotSee('Launch');
        $this->ok(! $this->ada->find('//form[contains(@action, "setValues")]'), 'A member can change the boxes of the main page');
        $this->ada->post('/activity/embed/setValues?id=6/homepage/index', array('activityNum' => '4'), 403);
    }

    /** What people did is listed on a page of its own; they can delete their entries. */
    public function activity() {
        $this->guest->open('/activity')->sees('Ada Moss')->sees('Ben Fern');
        $this->ok(! $this->guest->hasButton('activity/log/remove'), 'A visitor can delete entries of the latest activity');
        $feed = new DOMDocument();
        $this->ok($feed->loadXML($this->guest->open('/activity/log/list?fmt=rss')->body), 'The feed of the latest activity is not valid');
        $this->ok($feed->getElementsByTagName('item')->length > 1, 'The feed of the latest activity is empty');
        $count = count($this->ben->open('/activity')->find('//*[contains(@class, "activityitem")]'));
        $this->ben->press('activity/log/remove');
        $this->same($count - 1, count($this->ben->open('/activity')->find('//*[contains(@class, "activityitem")]')), 'Entries after one was deleted');
    }

    /** The owner changes the menu of the network. */
    public function tabs() {
        $this->olivia->open('/main/tablayout/edit');
        $before = $this->olivia->data('xg_tabs_form');
        $new = max(array_map(function ($name) { return preg_match('/^tabs\[(\d+)\]\[label\]$/', $name, $match) ? (int) $match[1] : 0; }, array_keys($before)));
        $this->olivia->submit('xg_tabs_form', array("tabs[$new][label]" => 'Our Garden Rules', "tabs[$new][createPage]" => '1'));
        $this->guest->open('/')->sees('Our Garden Rules');
        $this->guest->follow('Our Garden Rules');
        $page = $this->guest->url;
        $this->olivia->open('/main/tablayout/edit');
        $this->ok(count($this->olivia->data('xg_tabs_form')) > count($before), 'There is no new tab in the form');
        $this->olivia->press('main/tablayout/reset');
        $this->guest->open('/')->doesNotSee('Our Garden Rules');
        $this->guest->open($page);
    }

    /** Colours and pictures of the network. */
    public function appearance() {
        $this->olivia->open('/main/appearance/edit');
        $this->ok(count($this->olivia->find('//button[@name="theme"]')) >= 30, 'There are too few themes to choose from');
        $this->olivia->submit('xg_appearance', array('siteLinkColor' => '#123456', 'customCss' => '.xg_test { color: red } </style><script>'));
        $this->guest->open('/');
        $sheets = '';
        foreach ($this->guest->find('//link[@rel="stylesheet"]') as $link) { $sheets .= (new Visitor('Sheet', $this->url))->open($link->getAttribute('href'))->body; }
        $this->ok(strpos($sheets, '#123456') !== false, 'The colour of links is in none of the style sheets');
        $this->ok(strpos($sheets, '.xg_test') !== false, 'The own CSS is in none of the style sheets');
        $this->same('#123456', $this->olivia->open('/main/appearance/edit')->data('xg_appearance')['siteLinkColor'], 'The saved colour');
        $this->ada->open('/profiles/appearance/edit');
        $this->ada->open('/main/appearance/edit', 403);
    }

    /** Tries every choice of every box on a page. Returns the addresses to which the settings were sent. */
    private function tryBoxes(Visitor $person, $page) {
        $boxes = array();
        foreach ($person->open($page)->find('//form[contains(@action, "etValues")]') as $form) { $boxes[] = preg_replace('/&xg_back=.*/', '', parse_url($form->getAttribute('action'), PHP_URL_PATH) . '?' . parse_url($form->getAttribute('action'), PHP_URL_QUERY)); }
        foreach ($boxes as $box) {
            for ($round = 0, $rounds = 1; $round < $rounds; $round++) {
                $values = $chosen = array();
                foreach ($person->document()->query('.//select | .//input[@type="checkbox"]', $person->form($box)) as $field) {
                    if ($field->nodeName === 'input') { $values[$field->getAttribute('name')] = $round % 2 ? $field->getAttribute('value') : '0'; continue; }
                    $options = $field->getElementsByTagName('option');
                    $rounds = max($rounds, $options->length);
                    $values[$field->getAttribute('name')] = $chosen[$field->getAttribute('name')] = $options[$round % $options->length]->getAttribute('value');
                }
                $person->submit($box, $values);
                $saved = $person->data($box);
                foreach ($chosen as $name => $value) { $this->same($value, $saved[$name], "The setting $name of the box $box"); }
            }
        }
        return $boxes;
    }

    /** Returns the places that the main page has for one of the boxes on the page with the features. */
    private function placesOf($i) {
        $select = $this->olivia->document()->query('.//select[@name="places[]"]', $this->olivia->form('xg_features_form'))[$i];
        return array_map(function ($option) { return $option->getAttribute('value'); }, iterator_to_array($select->getElementsByTagName('option')));
    }
}
