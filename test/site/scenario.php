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
        if (! preg_match('/boundary="?([^";\s]+)/', implode("\n", (array) $mail['headers']), $match)) {
            return array('text' => ($mail['headers']['Content-Transfer-Encoding'] ?? '') === 'base64' ? base64_decode($mail['body']) : $mail['body'], 'html' => '');
        }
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

    /**
     * @param $people array  name => person
     * @param $isPending boolean  whether administrators have to approve new members
     */
    private function join(array $people, $isPending = false) {
        foreach ($people as $person) { $person->open('/sign-up'); }
        sleep(3); // people need some time to fill in a form
        foreach ($people as $name => $person) {
            $token = $person->data('doSignUp')['captchaToken'];
            $person->submit('doSignUp', array('emailAddress' => $this->addressOf($name), 'password' => self::PASSWORD, 'passwordConfirmation' => self::PASSWORD,
                    'birthdateMonth' => '4', 'birthdateDay' => '12', 'birthdateYear' => '1988', 'tosAgree' => 'true', 'captchaValue' => self::captcha($token)));
            $person->submit('createProfile', array('fullName' => $name, 'photo' => $this->picture($name, 'jpeg', 500, 500), 'location' => 'Greenfield', 'country' => 'GB'));
            if ($isPending) { $person->sees('pending approval'); } else { $person->open('/')->sees($name); }
        }
    }

    /** Returns a person's e-mail address; see join(). */
    private function addressOf($name) {
        return strtolower(strtok($name, ' ')) . "-$this->run@example.com";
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

    /** Returns the first address in a mail that leads to a page whose path contains the given word (or whose parameters do, if it ends in “=”). */
    private function addressIn(array $mail, $word) {
        preg_match_all('~' . preg_quote($this->url, '~') . '[^\s<>"]*~', $mail['text'], $matches);
        foreach ($matches[0] as $address) { if ($word === '' || strpos(substr($word, -1) === '=' ? $address : (string) parse_url($address, PHP_URL_PATH), $word) !== false) { return $address; } }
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

    /** The owner's page about search engines. */
    public function seo() {
        $this->ben->open('/main/site/seo', 403);
        $values = array('google' => '<meta name="google-site-verification" content="abc-DEF_123" />', 'bing' => 'no "code" at all', 'twitter' => 'https://x.com/gardenfriends/', 'same_as' => "https://www.instagram.com/gardenfriends\njavascript:alert(1)",
                'redirects' => "/old-page.html /photo\n/neu → https://example.org/new", 'robots' => "Disallow: /secret\n<b>rubbish</b>", 'ai_training' => 'N', 'picture' => $this->picture('Preview', 'jpeg', 1200, 630));
        $this->olivia->open('/main/site/seo')->submit('xg_seo_form', array('redirects' => '/only-one'))->sees('cannot be read: 1');
        $this->olivia->submit('xg_seo_form', $values)->sees('successfully saved');
        $this->same('abc-DEF_123', $this->metaOf('/', 'google-site-verification'), 'The verification code of Google');
        $this->same(null, $this->metaOf('/', 'msvalidate.01'), 'A verification code that is none');
        $this->same('@gardenfriends', $this->metaOf('/', 'twitter:site'), 'The account on X');
        $this->same('1200', $this->metaOf('/', 'og:image:width'), 'The width of the picture for previews');
        $this->ok(strpos($this->guest->body, 'https://www.instagram.com/gardenfriends') !== false && strpos($this->guest->body, 'javascript:alert') === false, 'The pages elsewhere are wrong');
        $this->guest->open('/old-page.html')->sees('All Photos');
        $this->guest->open('/robots.txt');
        $this->ok(strpos($this->guest->body, 'User-agent: GPTBot') !== false && strpos($this->guest->body, "Disallow: /secret\n") !== false && strpos($this->guest->body, 'rubbish') === false, 'robots.txt is wrong');
        $this->same(200, $this->guest->open('/sitemap.xml')->status, 'The sitemap');

        // Hidden from search engines
        $this->olivia->open('/main/site/seo')->submit('xg_seo_form', array('visible' => 'N', 'redirects' => '', 'picture_action' => 'remove'));
        $this->ok(strpos((string) $this->metaOf('/', 'robots'), 'noindex') === 0, 'The network can still be listed');
        $this->guest->open('/sitemap.xml', 404);
        $this->guest->open('/old-page.html', 404);
        $this->olivia->open('/main/site/seo')->submit('xg_seo_form', array('visible' => 'Y', 'ai_training' => 'Y'));
        $this->ok(strpos((string) $this->metaOf('/', 'robots'), 'index') === 0, 'The network is not listed again');
        $this->ok(strpos($this->guest->open('/robots.txt')->body, 'GPTBot') === false, 'Robots for training are still refused');
    }

    /** The owner's pages about e-mail, protection, uploads, policies, and taking the network offline. */
    public function system() {
        $this->ben->open('/main/site/system', 403);
        $this->guest->open('/main/site/system')->sees('Sign In');
        $this->olivia->open('/main/site/system')->sees('MB');
        $this->olivia->submit('xg_system_mail', array('footer' => 'Garden Lane 1, <b>Greenville</b>', 'from' => 'nobody'))->sees('The email address is not valid.');
        $this->olivia->submit('xg_system_mail', array('transport' => 'smtp', 'host' => '', 'from' => ''))->sees('Please enter the name of the mail server');
        $this->olivia->open('/main/site/system')->submit('xg_system_mail', array('footer' => 'Garden Lane 1, <b>Greenville</b>', 'from' => 'garden@example.com'), 200, 'test=1')->sees('A test email is on its way');
        $mail = $this->mail($this->email, 'Test email from');
        $this->ok(strpos($mail['text'], 'can send emails') !== false, 'The test e-mail is wrong');
        $this->olivia->submit('xg_system_signup', array('service' => 'turnstile', 'site_key' => 'abc'))->sees('Please enter both keys');
        $this->olivia->open('/main/site/system')->submit('xg_system_uploads', array('max_upload_mb' => '300'));
        $this->same('300', $this->olivia->data('xg_system_uploads')['max_upload_mb'], 'The largest upload');
        $this->olivia->submit('xg_system_work', array())->sees('The waiting work has been done');
        $this->olivia->submit('xg_system_cache', array());

        // Policies
        $this->guest->open('/privacy')->sees('This page explains which data');
        $this->olivia->open('/main/site/policies')->submit('xg_policies_form', array('privacyPolicy' => '<h2>Our garden</h2><p>We keep <b>seeds</b> only.</p><script>bad()</script>'))->sees('Your own text is used');
        $this->guest->open('/privacy')->sees('We keep seeds only.')->doesNotSee('bad()');
        $this->guest->open('/terms')->sees('Terms of Service');
        $this->olivia->submit('xg_policies_form', array('privacyPolicy_general' => '1'));
        $this->guest->open('/privacy')->sees('This page explains which data');

        // Offline
        $this->olivia->open('/main/admin/manage')->submit('setOnline', array())->sees('Your network is offline');
        $this->guest->open('/', 503)->sees('is offline');
        $this->ben->open('/photo', 503)->sees('Sign Out');
        $this->ben->open('/main/authorization/signOut')->sees('You are signed in as Ben Fern'); // a plain link only asks
        $this->guest->open('/sitemap.xml', 503);
        $this->guest->open('/sign-in')->sees('Password');
        $this->olivia->open('/')->sees('Garden');
        $this->olivia->open('/main/admin/manage')->submit('setOnline', array())->sees('Your network is online');
        $this->guest->open('/');
        $this->guest->open('/chat', 404);
        $this->guest->open('/opensocial', 404);
        $this->olivia->open('/main/facebook/setup', 404);
    }

    /** Who may see and join the network, and what members may do. */
    public function privacy() {
        $this->ada->open('/main/privacy/edit', 403);
        $form = 'xg_privacy_form';
        $this->olivia->open('/main/privacy/edit')->submit($form, array('access' => 'homepage'))->sees('successfully saved');
        $this->guest->open('/')->sees('Garden Friends');
        $this->guest->open('/photo')->sees('click here to sign up');
        $this->ok(strpos($this->guest->url, 'sign') !== false, 'Visitors can see photos: ' . $this->guest->url);
        $this->ada->open('/photo')->sees('All Photos');

        $this->olivia->submit($form, array('access' => 'invited'));
        $this->guest->open('/');
        $this->ok(strpos($this->guest->url, 'sign') !== false, 'Visitors can see a private network: ' . $this->guest->url);
        $this->guest->open('/sitemap.xml', 404);
        $this->ok(preg_match('/^Disallow: \/$/m', $this->guest->open('/robots.txt')->body) === 1, 'Robots may read a private network');
        $this->guest->open('/sign-up')->doesNotSee('Birthday');
        $address = $this->olivia->find('//input[@id="xg_invitation_url"]')[0]->getAttribute('value');
        (new Visitor('Invited', $this->url))->open($address)->sees('Birthday');
        $this->olivia->press('Create New Invitation Link');
        $this->ok($this->olivia->find('//input[@id="xg_invitation_url"]')[0]->getAttribute('value') !== $address, 'The invitation link is still the old one');
        (new Visitor('Too late', $this->url))->open($address)->doesNotSee('Birthday');

        $this->olivia->submit($form, array('access' => 'members', 'groupCreation' => 'N', 'eventCreation' => 'N'));
        $this->guest->open('/sign-up')->sees('Birthday');
        $this->ben->open('/groups/group/new', 403);
        $this->ben->open('/events/event/new')->doesNotSee('Add an event');
        $this->ok(strpos($this->ben->url, 'event/new') === false, 'Members can add events although they may not');
        $this->olivia->submit($form, array('access' => 'everything', 'groupCreation' => 'Y', 'eventCreation' => 'Y'));
        $this->ben->open('/groups/group/new');
        $this->guest->open('/photo')->sees('All Photos');
        $this->ok(strpos($this->guest->open('/sitemap.xml')->body, 'sitemap-photo-1.xml') !== false, 'The photos are not public again');
        $this->ok(strpos($this->guest->body, 'sitemap-user-1.xml') !== false, 'The profiles of members are missing in the sitemap');
    }

    /** The administrators' pages about profile questions, latest activity, badges, and messages to everybody. */
    public function settings() {
        // Profile questions
        $form = 'xg_questions_form';
        $new = count($this->olivia->open('/main/membership/questions')->find('//ul[@data-sortable="questions"]/li'));
        $this->olivia->submit($form, array("questions[$new][question_title]" => 'Favourite <b>season</b>', "questions[$new][answer_type]" => 'select'))->sees('Please enter the choices for “Favourite season”');
        $this->olivia->submit($form, array("questions[$new][answer_choices]" => 'Spring, Summer , Autumn,,Winter', "questions[$new][required]" => '1'))->sees('successfully saved');
        $this->olivia->submit($form, array('questions[' . ($new + 1) . '][question_title]' => 'Shoe size', 'questions[' . ($new + 1) . '][private]' => '1'));
        $this->same('Spring, Summer, Autumn, Winter', $this->olivia->data($form)["questions[$new][answer_choices]"], 'The choices');
        $this->olivia->submit($form, array(), 200, 'move=' . ($new + 1) . ':-1');
        $this->same('Shoe size', $this->olivia->data($form)["questions[$new][question_title]"], 'The question that was moved up');
        $this->ada->open('/profiles/settings/editProfileInfo')->sees('Favourite season')->sees('Shoe size')->sees('Autumn');
        $this->olivia->submit($form, array(), 200, 'remove=' . $new);
        $this->ada->open('/profiles/settings/editProfileInfo')->sees('Favourite season')->doesNotSee('Shoe size');
        $this->ben->open('/main/membership/questions', 403);

        // Latest activity
        $this->olivia->open('/main/activity/edit')->submit('activity_form', array('logNewMembers' => 'N'));
        $this->ok(! in_array('Y', (array) ($this->olivia->data('activity_form')['logNewMembers'] ?? ''), true), 'The setting for new members');
        $this->olivia->submit('activity_form', array('logNewMembers' => 'Y'));
        $this->olivia->submit('activity_message_form', array('custommessage' => 'The <i>greenhouse</i> is open & warm'), 200, 'addMessage=custom');
        $this->guest->open('/activity')->sees('greenhouse');
        $this->olivia->open('/main/activity/edit')->submit('activity_message_form', array(), 200, 'addMessage=fact');
        $this->guest->open('/activity')->sees('members');

        // Badges
        $this->olivia->open('/main/embeddable/edit')->submit('xg_embed_settings', array('bgColor' => '#ABCDEF'));
        $this->same('#ABCDEF', strtoupper($this->olivia->data('xg_embed_settings')['bgColor']), 'The colour of badges');

        // A message to everybody
        $this->ben->open('/main/membership/broadcast', 403);
        $this->olivia->open('/main/membership/broadcast')->submit('xg_broadcast_form', array('subject' => 'Harvest & feast', 'body' => "Bring a <basket>.\nSee you there!"))->sees('Your message has been sent');
        $mail = $this->mail($this->addressOf('Ben Fern'), 'Harvest & feast');
        $this->ok(strpos($mail['text'], 'See you there!') !== false, 'The message to everybody is incomplete');
        $this->ok($this->hasMail($this->email), 'The sender got no copy');
    }

    /** Categories of the forum, and its styles. */
    public function categories() {
        $form = 'xg_forum_form';
        $new = function ($title, $rights, $description = '') use ($form) {
            $i = count($this->olivia->open('/forum/manage/index')->find('//ul[@data-sortable="categories"]/li'));
            $this->olivia->submit($form, array("categories[$i][title]" => $title, "categories[$i][rights]" => $rights, "categories[$i][description]" => $description))->sees('successfully saved');
        };
        $this->ada->open('/forum/manage/index', 403);
        $new('General', 'all');
        $new('News', 'none', 'From <b>the team</b>');
        $new('Questions', 'reply');
        $this->guest->open('/forum')->sees('General')->sees('News')->sees('From the team');
        $this->olivia->open('/forum/topic/new')->submit('add_topic_form', array('title' => 'We have a greenhouse', 'description' => 'It is warm in there.', 'categoryId' => $this->category('News')));
        $news = $this->olivia->url;
        $this->olivia->open('/forum/topic/new')->submit('add_topic_form', array('title' => 'What grows in shade?', 'description' => 'Tell us.', 'categoryId' => $this->category('Questions')));
        $question = $this->olivia->url;
        $this->ada->open('/forum/topic/new')->doesNotSee('News');
        $newsId = array_search('News', $this->categories, true);
        $this->ada->submit('add_topic_form', array('title' => 'Compost', 'description' => 'Hot or cold?', 'categoryId' => $newsId), 403);
        $this->ada->open('/forum/topic/new')->submit('add_topic_form', array('title' => 'Compost', 'description' => 'Hot or cold?', 'categoryId' => ''))->sees('General');
        $topic = $this->ada->url;
        $this->ok(! $this->ada->open($news)->find('//form[contains(@action, "comment/create")]'), 'Members can reply where only administrators may write');
        $this->olivia->open($news)->submit('comment/create', array('description' => 'And bright.'))->sees('And bright.');
        $this->ada->open($question)->submit('comment/create', array('description' => 'Hostas and ferns.'))->sees('Hostas and ferns.');
        foreach (array('categories', 'latestByTime', 'latestByCategory') as $style) {
            $this->olivia->open('/forum/manage/index')->submit($form, array('forumMainStyle' => $style));
            $this->guest->open('/forum')->sees($style === 'latestByTime' ? 'Compost' : 'Questions');
            $this->guest->open('/')->sees('Compost');
        }
        // Replies below replies
        $this->olivia->submit($form, array('threadingModel' => 'threaded'));
        $this->ben->open($topic)->submit('comment/create', array('description' => 'Hot, because of the seeds.'))->sees('Hot, because of the seeds.');
        $this->ada->open($topic)->sees('Hot, because of the seeds.');
        $forms = $this->ada->find('//form[contains(@action, "comment/create")][contains(@action, "parentCommentId")]');
        $this->ok(count($forms) === 1, 'A reply cannot be answered: ' . count($forms));
        $this->ada->submit($forms[0]->getAttribute('action'), array('description' => 'Good point!'))->sees('Good point!');
        // Moving and removing
        $ids = array_map(static fn ($field) => $field->getAttribute('value'), $this->olivia->open('/forum/manage/index')->find('//ul[@data-sortable="categories"]//input[contains(@name, "[id]")]'));
        $this->olivia->submit($form, array(), 200, 'move=1:-1');
        $this->same('News', $this->olivia->data($form)['categories[0][title]'], 'The first category after moving');
        $this->olivia->submit($form, array(), 200, 'remove=2');
        $this->ada->open($question)->sees('What grows in shade?')->sees('News');
        $this->olivia->open('/forum/manage/index')->submit($form, array('threadingModel' => 'flat', 'forumMainStyle' => 'categories'));
    }

    /** Returns the ID of a category on the form for new discussions. */
    private function category($title) {
        foreach ($this->olivia->find('//select[@name="categoryId"]/option') as $option) { $this->categories[$option->getAttribute('value')] = trim($option->textContent); }
        $id = array_search($title, $this->categories, true);
        $this->ok($id !== false, "There is no category “{$title}” to choose at " . $this->olivia->url);
        return $id;
    }

    /** @var array  ID => name of each category */
    private $categories = array();

    /** Changing texts, and adding a language. */
    public function language() {
        $editor = '/main/language/edit';
        // The number of the field in which a text is changed
        $field = function ($key) {
            foreach ($this->olivia->data('xg_texts_form') as $name => $value) { if ($value === $key) { return str_replace('[key]', '[text]', $name); } }
            throw new RuntimeException("$key is missing at " . $this->olivia->url);
        };
        $this->ada->open($editor, 403);
        $this->olivia->open($editor)->sees('English (US) is the language of your network');
        $this->olivia->open($editor . '?q=LATEST_ACTIVITY')->submit('xg_texts_form', array($field('LATEST_ACTIVITY') => 'News from the "garden" & 100 % <b>green</b>'))->sees('successfully saved');
        $this->guest->open('/')->sees('News from the "garden" & 100 % green')->doesNotSee('Latest Activity');
        $this->olivia->open($editor . '?filter=changed')->sees('Original: Latest Activity');
        // What is not in the original cannot be added
        $this->ada->open('/forum/topic/new')->submit('add_topic_form', array('title' => 'Words', 'description' => 'How do you call it?'));
        $this->olivia->open($editor . '?q=N_REPLIES');
        $wrong = array($field('N_REPLIES[1]') => 'One answer <script>alert(1)</script>', $field('N_REPLIES[n]') => '%s of %s answers');
        $this->olivia->submit('xg_texts_form', $wrong)->sees('The HTML tag “script” is not in the original text.')->sees('There are more “%s” than in the original.');
        $this->same('%s of %s answers', $this->olivia->data('xg_texts_form')[$field('N_REPLIES[n]')], 'What was entered is still there');
        $this->olivia->submit('xg_texts_form', array($field('N_REPLIES[1]') => 'One answer', $field('N_REPLIES[n]') => '%s answers'))->sees('successfully saved');
        $this->ada->submit('comment/create', array('description' => 'Words.'));
        $this->guest->open('/')->sees('One answer');
        $this->olivia->open($editor)->press('Reset Text to Original Version')->sees('successfully saved');
        $this->guest->open('/')->sees('Latest Activity')->doesNotSee('News from the');

        // A language that the program does not know
        $this->olivia->open($editor)->follow('Add a Language')->submit('xg_language_form', array('name' => 'Deutsch (Deutschland)', 'code' => 'de'))->sees('already been taken');
        $this->olivia->submit('xg_language_form', array('name' => 'Plattdüütsch', 'code' => 'nds', 'baseLocale' => 'de_DE'))->sees('Texts without a translation');
        $locale = array_search('Plattdüütsch', array_map('trim', $this->optionsOf('locale')), true);
        $this->olivia->press('Use Plattdüütsch in the network');
        $this->same('nds', $this->guest->open('/')->find('/html')[0]->getAttribute('lang'), 'The language of the page');
        $this->guest->sees('Anmelden');
        $this->olivia->open("/main/language/export?locale=$locale");
        $this->ok(strncmp($this->olivia->body, "\xEF\xBB\xBFname,original,text\n", 22) === 0 && strpos($this->olivia->headers['content-type'], 'text/csv') === 0, 'The table of texts: ' . substr($this->olivia->body, 0, 80));
        $upload = function ($table) use ($editor, $locale) { return $this->olivia->open("$editor?locale=$locale")->submit('xg_texts_file', array('file' => $this->textFile($table))); };
        $upload("something else\n")->sees('name')->sees('text');
        $upload("Name;Original;Text\nSIGN_IN;Sign In;Anmellen\nSIGN_UP;Sign Up;\n")->sees('Texts without a translation');
        $this->guest->open('/')->sees('Anmellen');
        $upload("name\ttext\nSIGN_IN\tAn%s\nSIGN_OUT\tAfmellen\n")->sees('SIGN_IN');
        $this->guest->open('/')->sees('Anmellen');
        $this->ok(strpos($this->olivia->open("$editor?locale=$locale&q=SIGN_OUT")->body, 'Afmellen') !== false, 'The other text of the table has been saved');
        $this->olivia->press('Sprache löschen');
        $this->same('de-DE', $this->guest->open('/')->find('/html')[0]->getAttribute('lang'), 'The language after deleting');
        $this->olivia->open($editor . '?locale=en_US')->press('English (US)');
        $this->same('en-US', $this->guest->open('/')->sees('Sign In')->find('/html')[0]->getAttribute('lang'), 'The language at the end');
    }

    /** Returns the choices of a list on the page that Olivia sees: value => name. */
    private function optionsOf($name) {
        $options = array();
        foreach ($this->olivia->find("//select[@name=\"$name\"]/option") as $option) { $options[$option->getAttribute('value')] = $option->textContent; }
        return $options;
    }

    /** Administrators accept, promote, ban and remove members. */
    public function management() {
        $privacy = 'xg_privacy_form';
        $list = 'xg_member_form';
        $box = function (Visitor $admin, $name) {
            $boxes = $admin->find('//form[@id="xg_member_form"]//input[@aria-label="' . $name . '"]');
            return $boxes ? $boxes[0]->getAttribute('name') : null;
        };
        // New members need an administrator's approval
        $this->olivia->open('/main/privacy/edit')->submit($privacy, array('approveMembers' => 'Y'));
        $dora = new Visitor('Dora', $this->url);
        $emil = new Visitor('Emil', $this->url);
        $this->join(array('Dora Vale' => $dora, 'Emil Stone' => $emil), true);
        $dora->open('/photo')->sees('pending approval');
        $dora->open('/photo/photo/new')->sees('must be approved');
        $this->guest->open('/members')->doesNotSee('Dora Vale');
        $this->ada->open('/main/membership/listPending', 403);
        $this->olivia->open('/main/admin/manage')->sees('2 New Members');
        $this->ok(strpos($this->mail($this->email, 'new member to approve')['text'], 'Emil Stone') !== false, 'The mail to the administrator does not name the new member');
        $this->olivia->open('/main/membership/listPending')->sees('Dora Vale')->sees('Emil Stone');
        $this->olivia->submit($list, array(), 422, 'operation=accept')->sees('Please select');
        $this->olivia->open('/main/membership/listPending')->submit($list, array($box($this->olivia, 'Dora Vale') => 'on'), 200, 'operation=accept');
        $dora->open('/photo')->doesNotSee('pending approval');
        $this->mail($this->addressOf('Dora Vale'), 'Garden Friends');
        $this->olivia->open('/main/membership/listPending')->submit($list, array($box($this->olivia, 'Emil Stone') => 'on'), 200, 'operation=decline')->doesNotSee('Emil Stone');
        $emil->open('/')->sees('Sign In');
        $emil->open('/sign-in')->submit('doSignIn', array('emailAddress' => $this->addressOf('Emil Stone'), 'password' => self::PASSWORD));
        $this->olivia->open('/main/privacy/edit')->submit($privacy, array('approveMembers' => 'N'));

        // Another administrator
        $this->ben->open('/main/admin/manage', 403);
        $this->olivia->open('/main/membership/listMembers')->submit($list, array($box($this->olivia, 'Ben Fern') => 'on'), 200, 'operation=promote');
        $this->ben->open('/main/admin/manage')->sees('Members')->doesNotSee('Search Engines');
        $this->ben->open('/main/site/system', 403);
        $this->ben->open('/main/membership/listMembers')->sees('Dora Vale');
        $this->same(null, $box($this->ben, 'Olivia Owner'), 'The box for choosing the owner');
        $this->same(0, count($this->ben->find('//button[@value="promote"]')), 'Buttons for making somebody an administrator, as seen by another administrator');
        $csv = $this->ben->open('/main/membership/downloadMemberData')->body;
        $this->ok(strpos($csv, $this->addressOf('Dora Vale')) !== false && strpos($csv, 'Cora Reed') !== false, 'The table of members is incomplete');
        $this->ada->open('/main/membership/downloadMemberData', 403);

        // Somebody who misbehaves
        $dora->open('/photo/photo/new')->submit('add_photos_form', array('photo01' => $this->picture('Nettles')))->submit('editMultiplePhotosForm');
        $this->ada->open('/photo')->sees('nettles');
        $dora->open($this->made['photo'])->submit('comment_form', array('comment' => 'Buy cheap fertilizer!'));
        $this->ben->open('/main/membership/listMembers')->press('Ban from Network', 200, array($box($this->ben, 'Dora Vale') => 'on'));
        $dora->open('/')->sees('banned');
        $dora->open('/photo/photo/new')->sees('banned');
        $this->guest->open('/photo')->doesNotSee('nettles');
        $this->guest->open($this->made['photo'])->doesNotSee('fertilizer');
        $this->guest->open('/members')->doesNotSee('Dora Vale');
        $this->ben->open('/main/membership/listBanned')->sees('Dora Vale')->submit($list, array($box($this->ben, 'Dora Vale') => 'on'));
        $dora->open('/')->doesNotSee('banned')->sees('Dora Vale');
        $this->guest->open('/members')->sees('Dora Vale');
        $this->olivia->open('/main/membership/listAdministrators')->sees('Ben Fern')->submit($list, array($box($this->olivia, 'Ben Fern') => 'on'), 200, 'operation=demote');
        $this->ben->open('/main/admin/manage', 403);

        // Invitations that nobody has answered
        $this->olivia->open('/invite')->submit('invite_by_emails', array('emailAddresses' => "greta-$this->run@example.com, hugo-$this->run@example.com"));
        $this->mail("greta-$this->run@", 'Garden Friends');
        $this->olivia->open('/main/membership/listInvited')->sees("greta-$this->run@example.com");
        $this->olivia->submit($list, array($box($this->olivia, "hugo-$this->run") => 'on'), 200, 'operation=resend')->sees('resent');
        $this->olivia->open('/main/membership/listInvited')->submit($list, array($box($this->olivia, "greta-$this->run") => 'on'), 200, 'operation=cancel');
        $this->olivia->open('/main/membership/listInvited')->sees("hugo-$this->run@example.com")->doesNotSee("greta-$this->run@example.com");
    }

    /** What members do with their accounts: a forgotten password, a new address, less e-mail, and leaving. */
    public function account() {
        $fay = new Visitor('Fay', $this->url);
        $this->join(array('Fay Reed' => $fay));
        $address = $this->addressOf('Fay Reed');
        // A forgotten password
        $phone = new Visitor("Fay's phone", $this->url);
        $phone->open('/sign-in')->follow('Forgot your password')->submit('doRequestPasswordReset', array('emailAddress' => $address))->sees('sent you an email');
        $link = $this->addressIn($this->mail($address, 'password'), 'reset=');
        $phone->open($link)->submit('updatePassword', array('password' => 'short'))->sees('at least 8');
        $phone->submit('updatePassword', array('password' => 'lavender and thyme'));
        $phone->open('/profiles/settings/editProfileInfo')->sees('Fay Reed');
        $fay->open('/profiles/settings/editProfileInfo')->sees('Password'); // the other browser has to sign in again
        $this->ok(strpos($fay->url, 'signIn') !== false, 'Other browsers stay signed in after the password has been changed');
        (new Visitor('Thief', $this->url))->open($link)->sees('no longer valid');
        $fay->open('/sign-in')->submit('doSignIn', array('emailAddress' => $address, 'password' => self::PASSWORD));
        $fay->submit('doSignIn', array('password' => 'lavender and thyme'))->open('/')->sees('Fay Reed');
        // A new password, with the current one
        $fay->open('/profiles/settings/editPassword')->submit('updatePassword', array('currentPassword' => 'wrong one', 'newPassword' => 'rosemary & sage', 'confirmPassword' => 'rosemary & sage'));
        $fay->submit('updatePassword', array('currentPassword' => 'lavender and thyme', 'newPassword' => 'rosemary & sage', 'confirmPassword' => 'rosemary & sage'))->sees('successfully saved');

        $newAddress = "flower-$this->run@example.com";
        // A new e-mail address. The former one can be restored in case somebody else has done it
        $fay->open('/profiles/settings/editEmailAddress')->submit('updateEmailAddress', array('emailAddress' => $newAddress, 'password' => 'wrong one'));
        $fay->submit('updateEmailAddress', array('emailAddress' => $newAddress, 'password' => 'rosemary & sage'))->sees($newAddress);
        $undo = $this->addressIn($this->mail($address, 'email address'), 'restoreEmailAddress');
        $phone->open($undo)->sees($address)->submit('restoreEmailAddress')->submit('updatePassword', array('password' => 'mint and parsley'));
        $phone->open('/profiles/settings/editProfileInfo')->sees($address)->doesNotSee($newAddress);
        $fay->open('/profiles/settings/editProfileInfo');
        $this->ok(strpos($fay->url, 'signIn') !== false, 'Whoever changed the address is still signed in');
        (new Visitor('Thief', $this->url))->open($undo)->sees('no longer valid');
        $fay = $phone;

        // Less e-mail, without signing in
        $fay->open('/');
        $page = $this->guest->open('/members')->link('Fay Reed');
        $this->ada->open($page)->submit('friendrequest/create', array('message' => 'Hello Fay'));
        $mail = $this->mail($address, 'Ada Moss');
        $link = $this->addressIn($mail, 'unsubscribe');
        $this->ok(strpos(json_encode($mail['headers']), 'List-Unsubscribe=One-Click') !== false, 'Mail programs cannot offer to unsubscribe');
        $anybody = new Visitor('Mail program', $this->url);
        $anybody->open($link)->sees('Fay Reed')->submit('blockSender')->sees('Ada Moss');
        $anybody->open($link)->submit('blockKind');
        $this->ok(! isset($fay->open('/profiles/profile/emailSettings')->data('settings_form')['emailFriendRequestPref']), 'The kind of e-mail is still switched on');
        $this->olivia->open($page)->submit('friendrequest/create', array('message' => 'Hello again'));
        sleep(1);
        $this->ok(! $this->hasMailWith($address, 'Olivia Owner'), 'An e-mail of a kind that was switched off');
        $anybody->request('POST', str_replace('&amp;', '&', $link), array('List-Unsubscribe' => 'One-Click'));
        $anybody->open($link)->submit('blockAll');
        $anybody->open('/unsubscribe?code=nonsense')->sees('This link is not complete');

        // Leaving. Everything that belongs to the person goes
        $fay->open('/photo/photo/new')->submit('add_photos_form', array('photo01' => $this->picture('Foxgloves')))->submit('editMultiplePhotosForm');
        $this->ada->open('/photo')->follow('Foxgloves');
        $photo = $this->ada->url;
        $fay->open('/profiles/settings/editProfileInfo')->press('Leave Garden Friends');
        $fay->open('/')->sees('Sign In');
        $this->guest->open($page, 404);
        $this->guest->open($photo, 404);
        $fay->open('/sign-in')->submit('doSignIn', array('emailAddress' => $address, 'password' => 'mint and parsley'));
        $this->olivia->open('/main/membership/listMembers')->doesNotSee('Fay Reed');
    }

    private function hasMailWith($to, $words) {
        foreach ($this->mails && is_file($this->mails) ? file($this->mails) : array() as $line) {
            $mail = json_decode($line, true);
            if (strpos($mail['to'], $to) !== false && strpos($mail['subject'], $words) !== false) { return true; }
        }
        return false;
    }

    /** Returns the content of a <meta> element of a page as signed-out people get it. */
    private function metaOf($page, $name) {
        $elements = $this->guest->open($page)->find("//meta[@name='$name' or @property='$name']");
        return $elements ? $elements[0]->getAttribute('content') : null;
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
