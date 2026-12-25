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

    const PASSWORD = 'violets and roses';

    /** Parts that others cannot do without */
    const NEEDED = array('launch', 'members');

    public function __construct($url, $email, $password) {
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
                printf("ok     %-16s %.1f s\n", $name, microtime(true) - $start);
            } catch (Throwable $e) {
                $failures++;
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
        $this->olivia->submit('appProfile', array('name' => 'Garden Friends', 'tagline' => 'Grow together', 'description' => 'A friendly place for people who love plants', 'tags' => 'garden, plants, flowers', 'successTarget' => $this->url . '/main/feature/add'));
        $this->olivia->open('/main/feature/add');
        $this->olivia->open('/main/appearance/edit');
        $this->olivia->open('/main/admin/launch');
        $this->olivia->open('/');
    }

    /** People sign up and fill in their profiles. */
    public function members() {
        $this->join($this->ada, 'Ada Moss', "ada-$this->run@example.com");
        $this->join($this->ben, 'Ben Fern', "ben-$this->run@example.com");
        $this->guest->open('/members')->sees('Ada Moss')->sees('Ben Fern');
        $this->made['Ada'] = $this->guest->link('Ada Moss');
        $this->made['Ben'] = $this->guest->link('Ben Fern');
        $this->guest->open($this->made['Ada'])->sees('Ada Moss');
    }

    private function join(Visitor $person, $name, $email) {
        $person->open('/sign-up');
        $token = $person->find('//input[@name="captchaToken"]')[0]->getAttribute('value');
        sleep(3); // people need some time to fill in a form
        $person->submit('doSignUp', array('emailAddress' => $email, 'password' => self::PASSWORD, 'passwordConfirmation' => self::PASSWORD,
                'birthdateMonth' => '4', 'birthdateDay' => '12', 'birthdateYear' => '1988', 'tosAgree' => 'true', 'captchaValue' => self::captcha($token)));
        $person->submit('createProfile', array('fullName' => $name, 'photo' => $this->picture($name, 'jpeg', 500, 500), 'location' => 'Greenfield', 'country' => 'GB'));
        $person->open('/')->sees($name);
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
        $this->ben->submit('updateMultiple', array());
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
}
