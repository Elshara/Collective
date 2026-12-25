<?php
/**
 * What happens on the test network. Every public method is one part; the order matters, because later parts
 * use what earlier ones have made.
 */
class Scenario {

    private $url, $email, $password;
    /** The owner, three members, and somebody who has not signed in */
    public $olivia, $ada, $ben, $cora, $guest;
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
        foreach (array('olivia' => 'Olivia', 'ada' => 'Ada', 'ben' => 'Ben', 'cora' => 'Cora', 'guest' => 'Guest') as $property => $name) { $this->$property = new Visitor($name, $url); }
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
        return trim(self::shorten(preg_replace('/^\[[^\]]+\] Page not shown: .*\n/m', '', $text))); // such answers are checked by their status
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

    /** Returns a file with the given text that can be uploaded as an address book. */
    private function textFile($text) {
        $path = tempnam(sys_get_temp_dir(), 'collective');
        file_put_contents($path, $text);
        register_shutdown_function(function () use ($path) { @unlink($path); });
        return new CURLFile($path, 'text/csv', 'addresses.csv');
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
        $this->join(array('Ada Moss' => $this->ada, 'Ben Fern' => $this->ben, 'Cora Reed' => $this->cora));
        $this->guest->open('/members')->sees('Ada Moss')->sees('Ben Fern');
        $this->made['Ada'] = $this->guest->link('Ada Moss');
        $this->made['Ben'] = $this->guest->link('Ben Fern');
        $this->made['Olivia'] = $this->guest->link('Olivia Owner');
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
        $this->ok(! $this->ben->hasButton('Feature'), 'Members can feature photos');
        $this->olivia->open($this->made['photo'])->press('Feature')->sees('This item will now appear');
        $this->ada->open('/activity')->sees('was featured');
        $this->olivia->press('Stop Featuring')->sees('This item will no longer appear');
        $this->guest->open('/main/promotion/promote?id=c1&type=photo', 405);
    }

    private function fieldsOf(Visitor $person, $form) {
        $names = array();
        foreach ($person->document()->query('.//*[@name]', $person->form($form)) as $field) { $names[$field->getAttribute('name')] = true; }
        return $names;
    }

    public function albums() {
        $photos = array();
        foreach (array('Red Tulips', 'Blue Asters', 'White Lilies') as $title) {
            $this->ada->open('/photo')->follow($title);
            preg_match('~/photo/(\d+)~', $this->ada->url, $match);
            $photos[$title] = 'c' . $match[1];
        }
        list($tulips, $asters, $lilies) = array_values($photos);
        $order = function () { return array_map(function ($field) { return $field->getAttribute('value'); }, $this->ada->find('//ul[@data-sortable="photos"]//input[@type="checkbox"]')); };

        // Buttons for other photos and for the order keep what has been entered; nothing is saved
        $this->ada->open('/photo/album/new')->submit('xg_album_form', array('title' => 'Spring Colours', 'photos[]' => array($tulips, $lilies)), 200, 'from=all:1');
        $this->same(array($tulips, $lilies), $order(), 'The chosen photos are not in the album');
        $this->same('Spring Colours', $this->ada->find('//input[@name="title"]')[0]->getAttribute('value'), 'The title is lost');
        $this->ada->submit('xg_album_form', array('photos[]' => array($tulips, $lilies)), 200, 'move=' . $lilies . ':-1');
        $this->same(array($lilies, $tulips), $order(), 'The order has not changed');
        $this->ada->submit('xg_album_form', array('title' => ''))->sees('Please enter a title.');
        $this->ada->submit('xg_album_form', array('title' => 'Spring Colours', 'description' => 'From &lt;script&gt;bad()&lt;/script&gt; my <b>garden</b>', 'cover' => $tulips));
        $this->ada->sees('Spring Colours')->sees('Red Tulips')->sees('White Lilies')->doesNotSee('Blue Asters');
        $this->ok(! $this->ada->find('//script[normalize-space(.) = "bad()"]'), 'The description of the album contains a script');
        $this->ok($this->ada->find('//b[.="garden"]'), 'The description has lost its bold text');
        $album = $this->ada->url;
        $this->made['album'] = $album;

        // From the page of a photo
        $this->ada->open('/photo')->follow('Blue Asters');
        $this->ada->submit('addPhoto', array('albumId' => $this->ada->find('//select[@name="albumId"]/option[normalize-space(.)="Spring Colours"]')[0]->getAttribute('value')))->sees('The photo is now in the album "Spring Colours".')->sees('Spring Colours');
        $this->ada->submit('addPhoto', array('newAlbumName' => 'Blue Things'));
        $this->guest->open($album)->sees('Blue Asters')->sees('Ada Moss');
        $this->guest->open('/photo/album/list')->sees('Spring Colours')->sees('Blue Things');

        // Only by the owner of the album
        $this->ada->open($album)->follow('Edit Album');
        $form = $this->ada->form('xg_album_form')->getAttribute('action');
        $this->ben->open(parse_url($this->ada->url, PHP_URL_PATH) . '?' . parse_url($this->ada->url, PHP_URL_QUERY), 403);
        $this->ben->post($form, array('title' => 'Mine'), 403);
        $this->ada->submit('xg_album_form', array('photos[]' => array($asters)))->sees('Blue Asters')->doesNotSee('Red Tulips');
        $this->ada->press('Delete Album');
        $this->guest->open('/photo/album/list')->doesNotSee('Spring Colours')->sees('Blue Things');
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
        // A new note; without a title there is no address for it
        $this->olivia->open('/notes/Watering%20plan?edit=true')->submit('index/save', array('content' => "<h3>Summer</h3>\n<p>Every evening, <b>never</b> at noon.</p><script>alert(1)</script>"))->sees('Every evening');
        $this->made['note'] = $this->olivia->url;
        $this->same(0, count($this->olivia->find('//div[contains(@class, "notes_body")]//script')), 'Scripts in a note');
        $this->guest->open($this->made['note'])->sees('Watering plan')->sees('never');
        $this->guest->open('/notes')->follow('All Notes')->sees('Watering plan');
        // Somebody else changes it while it is being edited: nothing is lost
        $second = clone $this->olivia;
        $this->olivia->open('/notes/Watering_plan?edit=true');
        $second->open('/notes/Watering_plan?edit=true')->submit('index/save', array('content' => '<p>Twice a week.</p>'))->sees('Twice a week.');
        $this->olivia->submit('index/save', array('content' => '<p>Three times a week.</p>'));
        $this->same('<p>Three times a week.</p>', $this->olivia->data('index/save')['content'], 'The text after somebody else has changed the note');
        $this->olivia->submit('index/save')->sees('Three times a week.');
        // Only administrators can write notes
        $this->ada->open('/notes/Pest_control?edit=true', 403);
        $this->ada->post('/notes/index/save?noteKey=Pest_control', array('content' => 'Mine', 'version' => 0), 403);
        $this->guest->open('/notes/Pest_control')->doesNotSee('Mine');
        // Another one is featured and deleted
        $this->olivia->open('/notes/Pest_control?edit=true')->submit('index/save', array('content' => '<p>Ladybirds!</p>'))->press('Feature')->sees('Ladybirds!');
        $this->olivia->press('Delete');
        $this->guest->open('/notes/Pest_control')->doesNotSee('Ladybirds!');
    }

    /** Ada and Ben become friends; a second request is ignored. */
    public function friends() {
        $this->ada->open($this->made['Ben'])->submit('friendrequest/create', array('message' => 'We met at the plant swap.'));
        $this->ada->open($this->made['Ben'])->sees('Request Sent');
        $this->ada->open('/profiles/friendrequest/listSent')->sees('Ben Fern');
        $this->ben->open('/profiles/friendrequest/listReceived')->sees('We met at the plant swap.');
        $this->ben->submit('friendrequest/process', array(), 200, 'accept');
        $this->ada->open($this->made['Ben'])->sees('Is Your Friend');
        $this->guest->open('/friends/' . basename(parse_url($this->made['Ada'], PHP_URL_PATH)))->sees('Ben Fern');
        $this->olivia->open($this->made['Ada'])->submit('friendrequest/create');
        $this->ada->open('/profiles/friendrequest/listReceived')->submit('friendrequest/process', array(), 200, 'ignore');
        $this->ok(! $this->ada->open('/profiles/friendrequest/listReceived')->find('//form[contains(@action, "friendrequest/process")]'), 'A request that was ignored is still listed');
        $this->ok(strpos($this->mail('ben', 'Ada Moss')['text'], 'We met at the plant swap.') !== false, 'The mail about the friend request does not contain the message');
    }

    /** Members write to each other. */
    public function messages() {
        // A new message to a friend. The entries stay when something is missing
        $this->ada->open('/profiles/message/new')->sees('Ben Fern');
        $this->ada->submit('xg_mail_compose', array('subject' => 'Seeds', 'message' => 'Shall we swap seeds?'))->sees('Please enter at least one recipient');
        $this->same('Shall we swap seeds?', $this->ada->data('xg_mail_compose')['message'], 'The text after an error');
        $this->ada->submit('xg_mail_compose', array('recipients' => 'nobody'))->sees('invalid email addresses')->sees('nobody');
        $ben = $this->ada->find('//input[@name="friends[]"]')[0]->getAttribute('value');
        $this->ada->submit('xg_mail_compose', array('recipients' => 'grandma@example.org', 'friends[]' => array($ben), 'message' => "Shall we swap <seeds>?\nSee https://example.org/swap"))->sees('Your message has been sent.');
        $this->ada->open('/profiles/message/listSent')->sees('Seeds')->sees('Ben Fern');
        $this->ok(strpos($this->mail('grandma@', 'Seeds')['text'], 'https://example.org/swap') !== false, 'The mail does not contain the message');
        // Ben reads and answers it
        $this->same('Inbox (1)', $this->inbox($this->ben), 'Unread messages');
        $this->ben->open('/profiles/message/listInbox')->sees('Ada Moss')->follow('Seeds')->sees('Shall we swap <seeds>?');
        $this->ok((bool) $this->ben->find('//a[@href="https://example.org/swap"]'), 'An address in a message is not a link');
        $this->ben->submit('xg_mail_reply', array('message' => 'Gladly! I have poppies.'))->sees('Your message has been sent.');
        $this->same('Inbox', $this->inbox($this->ben), 'Unread messages after reading');
        $this->ada->open('/profiles/message/listInbox')->follow('Seeds')->sees('Gladly! I have poppies.');
        $this->ok(count($this->ada->find('//details[contains(@class, "xg_earlier")]//blockquote')) === 1, 'The earlier message is not quoted');
        // To all recipients, or to somebody else
        $this->ben->open('/profiles/message/listInbox')->follow('Seeds')->follow('Reply All');
        $this->same(2, count($this->ben->find('//input[@name="presetRecipients[]"]')), 'Recipients of a reply to all');
        $this->ben->submit('xg_mail_compose', array('message' => 'Grandma, you too?'))->sees('has been sent');
        $this->ben->open('/profiles/message/listInbox')->follow('Seeds')->follow('Forward')->submit('xg_mail_compose', array('recipients' => 'aunt@example.org'))->sees('has been sent');
        $this->ok(strpos($this->mail('aunt@', 'Seeds')['text'], 'Shall we swap <seeds>?') !== false, 'The mail does not contain the forwarded message');
        // Folders
        $this->ben->open('/profiles/message/listInbox')->follow('Seeds')->press('archive')->sees('Your message has been archived.');
        $this->ben->open('/profiles/message/listInbox')->sees('You have no messages in your inbox.');
        $this->ben->open('/profiles/message/listArchive')->submit('xg_mailbox', array('ids[]' => $this->messageIds($this->ben)), 200, 'operation=inbox');
        $this->ben->open('/profiles/message/listInbox')->submit('xg_mailbox', array('ids[]' => $this->messageIds($this->ben)), 200, 'operation=markUnread');
        $this->same('Inbox (1)', $this->inbox($this->ben), 'Unread messages after marking one as unread');
        $this->ada->open('/profiles/message/listSent')->submit('xg_mailbox', array('ids[]' => $this->messageIds($this->ada)), 200, 'operation=delete');
        $this->ada->open('/profiles/message/listSent')->sees('You have no sent messages.');
        // From the page of a member; to all friends; and nobody can read the messages of others
        $this->ben->open($this->made['Olivia'])->follow('Send a Message')->submit('xg_mail_compose', array('subject' => 'Hello', 'message' => 'Nice network.'))->sees('Your message has been sent.');
        $this->olivia->open('/profiles/message/listInbox')->follow('Hello')->sees('Nice network.');
        $id = $this->olivia->find('//form[@id="xg_mail_reply"]')[0]->getAttribute('action');
        parse_str((string) parse_url($id, PHP_URL_QUERY), $place);
        $this->ada->open('/profiles/message/show?id=' . $place['id'], 404);
        $this->ada->open('/profiles/message/new?allFriends=1')->submit('xg_mail_compose', array('subject' => 'Everyone', 'message' => 'Open garden on Sunday.'))->sees('has been sent');
        $this->ben->open('/profiles/message/listInbox')->sees('Everyone');
        // Members can write to their friends and to administrators, but not to everybody
        $this->ada->post('/profiles/message/send', array('fixedRecipient' => 'nobody-at-all', 'message' => 'Hi'), 404);
        $this->ok(! $this->cora->open($this->made['Ada'])->find('//a[contains(@href, "message/newFromProfile")]'), 'Strangers are offered to write to a member');
        $this->cora->post('/profiles/message/send', array('fixedRecipient' => $this->screenName('Ada'), 'message' => 'Buy this!'), 403);
        $this->cora->post('/profiles/message/send', array('recipients' => implode(', ', array_map(static fn ($i) => "customer$i@example.org", range(1, 21))), 'message' => 'Buy this!'))->sees('one day');
        // Blocking
        $this->olivia->open('/profiles/message/show?id=' . $place['id'])->press('Block sender')->sees('has been blocked');
        $this->ben->open($this->made['Olivia'])->follow('Send a Message')->submit('xg_mail_compose', array('subject' => 'Hello again', 'message' => 'Did you get it?'));
        $this->olivia->open('/profiles/message/listInbox')->doesNotSee('Hello again');
        $this->guest->open('/profiles/message/listInbox')->sees('Sign In');
    }

    /** Members invite friends and other people to a group, an event and the network. */
    public function invitations() {
        // Friends into a group. The entries stay when something is missing
        $this->ada->open($this->made['group'])->follow('Invite More People')->sees('Ben Fern');
        $this->ada->submit('invite_friends_form', array('inviteFriendsMessage' => 'We need your advice.'))->sees('Please choose at least one person.');
        $this->same('We need your advice.', $this->ada->data('invite_friends_form')['inviteFriendsMessage'], 'The message after an error');
        $this->ada->submit('invite_friends_form', array('friends[]' => array($this->friend($this->ada))))->sees('Your invitations have been sent.');
        $mail = $this->mail('ben', 'Balcony Gardeners');
        $this->ok(strpos($mail['text'], 'We need your advice.') !== false, 'The invitation does not contain the message');
        $this->ben->open($this->addressIn($mail, 'group'))->sees('Ada Moss has invited you');
        $this->ben->press('Join Now')->sees('Balcony Gardeners');
        $this->ada->open('/groups')->follow('Balcony Gardeners')->follow('Invite More People')->sees('Already a member of this group');
        $this->same(0, count($this->ada->find('//input[@name="friends[]"][not(@disabled)]')), 'Friends who can still be invited');
        $this->cora->open($this->made['group'])->doesNotSee('Invite More People');
        // People into an event, by their addresses
        $this->ben->open($this->made['event'])->follow('Invite More People')->sees('Already RSVPed');
        $this->ben->submit('invite_by_emails', array('emailAddresses' => 'cora at example'))->sees('do not seem to be valid');
        $this->ben->submit('invite_by_emails', array('emailAddresses' => "cora-$this->run@example.com, Dora Dell <dora-$this->run@example.com>", 'message' => 'There will be cake.'))->sees('Your invitations have been sent.');
        $this->cora->open($this->addressIn($this->mail('cora', 'Seed Swap'), 'events'))->sees('Ben Fern has invited you')->submit('rsvp', array('rsvp' => 'might_attend'));
        $this->guest->open($this->made['event'])->sees('Might attend (1)')->sees('Invited guest')->doesNotSee('dora');
        $this->ben->open($this->made['event']);
        $lists = array_map(static fn ($link) => $link->getAttribute('href'), $this->ben->find('//a[contains(@href, "showAttendees")]'));
        $this->ben->open(end($lists))->sees('dora-');
        $this->ada->open(end($lists))->sees('Invited guest')->doesNotSee('dora-');
        // Strangers into the network, from a file with addresses
        $file = $this->textFile("Name,E-mail Address\nEmil Elm,emil-$this->run@example.com\nFinn Fir,finn-$this->run@example.com\nAda Moss,ada-$this->run@example.com\n");
        $this->ada->open('/invite')->sees('Anyone can join with this link')->submit('invite_from_file', array('file' => $file))->sees('Emil Elm')->sees('Finn Fir')->doesNotSee("ada-$this->run@");
        $this->ada->submit('contact_list_form', array('contacts[]' => array()))->sees('Please choose at least one person.');
        $this->ada->submit('contact_list_form', array('contacts[]' => array("emil-$this->run@example.com"), 'message' => 'Come and see my balcony.'))->sees('Your invitations have been sent.');
        $mail = $this->mail('emil', 'Come join me');
        $this->ok(strpos($mail['text'], 'Come and see my balcony.') !== false, 'The invitation to the network does not contain the message');
        $this->ok(! $this->hasMail('finn-'), 'Somebody who was not chosen has got an invitation');
        $this->ada->open('/invite')->submit('invite_from_file', array('file' => $this->textFile("Name\nNobody\n")))->sees('No Addresses Found');
        $emil = new Visitor('emil', $this->url);
        $emil->open($this->addressIn($mail, ''))->sees('Garden Friends');
    }

    /** Members send pages to friends. */
    public function sharing() {
        foreach (array('photo' => 'Red Tulips', 'topic' => 'slugs', 'post' => 'compost', 'event' => 'Seed Swap', 'group' => 'Balcony Gardeners', 'note' => 'Watering') as $made => $title) {
            if (empty($this->made[$made])) { throw new RuntimeException("The test has made no $made"); }
            $this->ada->open($this->made[$made])->follow('Send to friends')->sees('Share with Friends');
            $this->ok(mb_stripos($this->ada->text(), $title) !== false, "The page for sharing the $made does not name it");
        }
        $this->ada->open($this->made['photo'])->follow('Send to friends')->submit('invite_friends_form', array('friendSet' => 'ALL', 'inviteFriendsMessage' => 'Look at this one.'))->sees('Your message has been sent.');
        $mail = $this->mail('ben', 'Check out');
        $this->ok(strpos($mail['text'], 'Look at this one.') !== false, 'The mail does not contain the message');
        $this->guest->open($this->addressIn($mail, 'photo'))->sees('Red Tulips');
        $this->guest->open($this->made['photo'])->follow('Send to friends')->sees('Share this link');
        // Only pages of the network can be shared
        $this->ada->open('/main/sharing/share?type=url&title=Bargains&url=' . rawurlencode('https://example.org/shop'), 404);
        $this->ada->open('/main/sharing/share?type=url&title=Members&url=' . rawurlencode($this->url . '/members'))->sees('Members');
    }

    /** Returns the value that stands for the first friend in the list of friends. */
    private function friend(Visitor $person) {
        return $person->find('//input[@name="friends[]"]')[0]->getAttribute('value');
    }

    /** Returns the first address in a mail that leads to a page whose path contains the given word. */
    private function addressIn(array $mail, $word) {
        preg_match_all('~' . preg_quote($this->url, '~') . '[^\s<>"]*~', $mail['text'], $matches);
        foreach ($matches[0] as $address) { if ($word === '' || strpos((string) parse_url($address, PHP_URL_PATH), $word) !== false) { return $address; } }
        throw new RuntimeException("The mail “{$mail['subject']}” contains no address with “{$word}”:\n$mail[text]");
    }

    /** Returns whether anything has been sent to an address. */
    private function hasMail($to) {
        foreach ($this->mails && is_file($this->mails) ? file($this->mails) : array() as $line) { if (strpos(json_decode($line, true)['to'], $to) !== false) { return true; } }
        return false;
    }

    /** Returns the name by which the network knows a member, as another member sees it. */
    private function screenName($name) {
        preg_match('/[?&]screenName=(\w+)/', $this->cora->open($this->made[$name])->form('friendrequest/create')->getAttribute('action'), $match);
        return $match[1];
    }

    /** Returns the title of a person's inbox with the number of new messages. */
    private function inbox($person) {
        return trim($person->open('/profiles/message/listInbox')->find('//ul[contains(@class, "page_tabs")]/li')[0]->textContent);
    }

    /** Returns the IDs of all messages on the page. */
    private function messageIds($person) {
        return array_map(static fn ($box) => $box->getAttribute('value'), $person->find('//input[@name="ids[]"]'));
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
