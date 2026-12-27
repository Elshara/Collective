<?php
// Fills the network of start.sh with example contents: people, spaces, posts, pictures, conversations
define('NF_APP_BASE', $argv[1] ?? '/tmp/collective-bench/site');
$_SERVER['HTTP_HOST'] = 'localhost:8084'; $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $_SERVER['REQUEST_METHOD'] = 'GET'; $_SERVER['REQUEST_URI'] = '/';
require NF_APP_BASE . '/runtime/bootstrap.php';
require NF_APP_BASE . '/collective/start.php';
use Collective\{Account, Action, Db, File, Link, Person, Setting, Idea};
mt_srand(7);
function image(int $w, int $h, array $from, array $to, int $flowers): string {
    $im = imagecreatetruecolor($w, $h);
    for ($y = 0; $y < $h; $y++) { $k = $y / $h; imageline($im, 0, $y, $w, $y, imagecolorallocate($im, (int) ($from[0] + ($to[0] - $from[0]) * $k), (int) ($from[1] + ($to[1] - $from[1]) * $k), (int) ($from[2] + ($to[2] - $from[2]) * $k))); }
    for ($n = 0; $n < $flowers; $n++) {
        $x = mt_rand(0, $w); $y = mt_rand((int) ($h * .35), $h); $r = mt_rand((int) ($w / 40), (int) ($w / 14));
        $c = [[236, 92, 120], [250, 200, 70], [255, 255, 255], [170, 110, 210], [240, 130, 60]][mt_rand(0, 4)];
        imagesetthickness($im, max(2, (int) ($r / 8))); imageline($im, $x, $y, $x + mt_rand(-9, 9), $h, imagecolorallocate($im, 40, 110, 60));
        for ($p = 0; $p < 6; $p++) { imagefilledellipse($im, (int) ($x + cos($p * 1.047) * $r * .7), (int) ($y + sin($p * 1.047) * $r * .7), $r, $r, imagecolorallocatealpha($im, $c[0], $c[1], $c[2], 20)); }
        imagefilledellipse($im, $x, $y, (int) ($r * .7), (int) ($r * .7), imagecolorallocate($im, 90, 60, 30));
    }
    imagejpeg($im, $path = tempnam(sys_get_temp_dir(), 'demo') . '.jpg', 88);
    return $path;
}
function act(string $action, $about, array $values, Person $who) {
    $outcome = Action::run($action, $about, $values, $who);
    if (! $outcome->isGood()) { echo "$action: ", $outcome->message, ' ', json_encode($outcome->problems), "\n"; }
    return $outcome->made ?? $about;
}
$owner = Person::of((string) Setting::get('owner'));
$people = [];
foreach ([['ada', 'Ada Lovewell', 'Rome', ['roses', 'compost', 'bees'], 'I grow roses on eleven balconies.'], ['ben', 'Ben Okafor', 'Lagos', ['vegetables', 'compost'], 'Tomatoes first, everything else later.'], ['cleo', 'Cleo Marchetti', 'Milan', ['roses', 'photography'], 'I take pictures of everything that blooms.'], ['dina', 'Dina Haddad', 'Amman', ['herbs', 'bees'], 'Herbs, tea and bees.'], ['emil', 'Emil Lindqvist', 'Uppsala', ['wild flowers', 'photography'], 'Meadows instead of lawns!'], ['fumi', 'Fumi Tanaka', 'Kyoto', ['moss', 'bonsai'], 'Slow plants for a fast world.']] as $n => [$name, $title, $city, $tags, $text]) {
    $people[$name] = Account::make(['name' => $name, 'title' => $title, 'email' => "$name@example.com", 'password' => 'violets and roses', 'city' => $city, 'tags' => $tags, 'text' => "<p>$text</p>"]);
    $file = image(480, 480, [[250, 190, 170], [160, 200, 240], [250, 220, 150], [190, 220, 180], [200, 190, 240], [180, 210, 200]][$n], [120, 160, 120], 9);
    $people[$name]->avatar = File::add($file, "$name.jpg", $people[$name]);
    if ($n < 3) { $people[$name]->cover = File::add(image(1600, 500, [170, 210, 240], [90, 150, 90], 40), 'wide.jpg', $people[$name]); }
    $people[$name]->save();
}
extract($people);
foreach ([[$ada, $ben], [$ben, $ada], [$cleo, $ada], [$dina, $ada], [$emil, $cleo], [$ada, $cleo], [$fumi, $ada], [$owner, $ada], [$owner, $ben]] as [$who, $whom]) { act('follow', $whom, [], $who); }
$cora = Account::make(['name' => 'cora', 'title' => 'Cora Miles', 'email' => 'cora@example.com', 'password' => 'violets and roses']); $cora->role = 'moderator'; $cora->save();
$space = act('publish', null, ['kind' => 'space', 'title' => 'Rose growers', 'name' => 'roses', 'summary' => 'Everything about roses: cutting, planting, naming', 'text' => 'We meet every first Sunday. Beginners are welcome!', 'joining' => 'open', 'offers' => ['post', 'photo', 'event', 'topic', 'question', 'sentence', 'article'], 'cover' => null, 'tags' => 'roses'], $ada);
$space->cover = File::add(image(1600, 500, [250, 210, 220], [150, 90, 110], 50), 'roses.jpg', $ada); $space->avatar = File::add(image(400, 400, [250, 210, 220], [200, 90, 110], 6), 'rose.jpg', $ada); $space->save();
$second = act('publish', null, ['kind' => 'space', 'title' => 'Balcony farmers', 'name' => 'balcony', 'summary' => 'Vegetables on less than four square metres', 'text' => 'Pots, sun, water.', 'joining' => 'ask', 'questions' => ['How large is your balcony?', 'What do you grow?'], 'tags' => 'vegetables'], $ben);
$third = act('publish', null, ['kind' => 'space', 'title' => 'The quiet corner', 'name' => 'quiet', 'summary' => 'Only for invited people', 'joining' => 'invite', 'contents' => 'insiders'], $emil);
foreach ([$ben, $cleo, $dina, $fumi] as $who) { act('join', $space, [], $who); }
act('join', $second, ['answer1' => 'Three square metres', 'answer2' => 'Basil'], $dina);
$posts = [];
$posts[] = act('publish', null, ['kind' => 'post', 'text' => "The first **roses** are out!\n\nI have tried coffee grounds this winter, and it seems they like it. #roses #compost\n\nWhat do you give yours, @cleo?", 'text_format' => 'markdown'], $ada);
foreach (range(1, 9) as $n) {
    $who = [$ada, $cleo, $emil, $fumi, $cleo, $ben, $cleo, $emil, $dina][$n - 1];
    $w = [1600, 1200, 1500][$n % 3]; $h = [1100, 1500, 900][$n % 3];
    $title = ['Roses at dawn', 'After the rain', 'Meadow in June', 'Moss garden', 'Yellow against blue', 'First tomatoes', 'Light in the evening', 'Wild carrots', 'Thyme and sage'][$n - 1];
    $photo = Idea::make('photo', ['title' => $title, 'text' => "<p>$title, taken with my phone.</p>", 'tags' => [['roses'], ['photography'], ['wild flowers'], ['moss'], ['photography'], ['vegetables'], ['roses', 'photography'], ['wild flowers'], ['herbs']][$n - 1], 'state' => 'public', 'published' => time() - $n * 7300], $who);
    $photo->image = File::add(image($w, $h, [[250, 220, 190], [170, 210, 240], [255, 240, 200]][$n % 3], [[90, 140, 90], [60, 110, 90], [130, 160, 90]][$n % 3], 26), "photo$n.jpg", $who);
    $photo->save(); $posts[] = $photo;
}
$posts[] = act('publish', null, ['kind' => 'article', 'title' => 'How to cut roses without fear', 'summary' => 'Three cuts, one rule: always above an outward-facing bud.', 'text' => '<h2>When?</h2><p>As soon as the forsythia blooms.</p><h2>How?</h2><p>With <strong>sharp</strong> scissors, at an angle, half a centimetre above a bud that looks outwards.</p><blockquote><p>Whoever cuts too little has a shrub, whoever cuts too much has next year.</p></blockquote><ol><li>Take out everything that is dead.</li><li>Take out what crosses.</li><li>Shorten the rest by a third.</li></ol><table><thead><tr><th>Kind</th><th>Height after cutting</th></tr></thead><tbody><tr><td>Bedding rose</td><td>20–30 cm</td></tr><tr><td>Shrub rose</td><td>60–80 cm</td></tr></tbody></table><h2>And then?</h2><p>Water, compost, patience.</p>', 'tags' => 'roses, winter', 'place' => $space->id], $ada);
$posts[] = act('publish', null, ['kind' => 'event', 'title' => 'Open garden day', 'time' => ['from' => '+9 days 14:00', 'to' => '+9 days 18:00'], 'where' => 'spot', 'spot' => ['address' => 'Via dei Fiori 12, Rome'], 'text' => 'Cake, lemonade and cuttings to take home.', 'seats' => '30', 'tags' => 'roses'], $ada);
$posts[] = act('publish', null, ['kind' => 'event', 'title' => 'Compost for beginners', 'time' => ['from' => '+3 days 19:00', 'to' => '+3 days 20:30'], 'where' => 'online', 'online' => 'https://meet.example.org/compost', 'text' => 'We answer all questions about the heap.', 'tags' => 'compost'], $ben);
$poll = $posts[] = act('publish', null, ['kind' => 'poll', 'title' => 'What do you sow first?', 'options' => "Tomatoes\nPeppers\nLettuce\nI buy plants", 'text' => ''], $ben);
$question = $posts[] = act('publish', null, ['kind' => 'question', 'title' => 'Why do the leaves of my basil turn yellow?', 'text' => 'It stands in the kitchen window and gets water every day.', 'tags' => 'herbs'], $dina);
$posts[] = act('publish', null, ['kind' => 'topic', 'title' => 'Plans for the summer meeting', 'text' => 'Where shall we meet this year? I would like to see a garden by the sea.', 'place' => $space->id], $cleo);
$posts[] = act('publish', null, ['kind' => 'post', 'text' => 'Look at this: https://en.wikipedia.org/wiki/Rosa_gallica and tell me it is not the most beautiful one.'], $cleo);
$posts[] = act('publish', null, ['kind' => 'post', 'text' => 'Does anybody have **seeds of borage** left? I would send you some thyme.', 'text_format' => 'markdown'], $dina);
$draft = act('publish', null, ['kind' => 'post', 'text' => 'Not finished yet', 'state' => 'draft'], $ada);
act('vote', $poll, ['choice' => '1'], $ada); act('vote', $poll, ['choice' => '1'], $dina); act('vote', $poll, ['choice' => '3'], $cleo);
$answer = act('reply', $question, ['text' => 'It gets too much water. Every second day is enough, and never from above.'], $ada);
act('reply', $answer, ['text' => 'Thank you, I will try that!'], $dina);
act('reply', $question, ['text' => 'Mine did the same until I gave it a larger pot.'], $ben);
foreach ($posts as $n => $post) { foreach ([$ada, $ben, $cleo, $dina, $emil, $fumi] as $m => $who) { if ($who->id !== $post->person && ($n * 7 + $m * 5) % 3) { act('like', $post, ['value' => ['❤️', '👍', '🎉'][($n + $m) % 3]], $who); } } }
act('reply', $posts[0], ['text' => 'Horse manure, but I do not tell my neighbours. 😄'], $cleo); act('reply', $posts[0], ['text' => 'Coffee works for my tomatoes as well.'], $ben);
act('report', $posts[count($posts) - 2], ['why' => 'other', 'text' => 'Wikipedia again?'], $emil);
act('attend', $posts[11], ['value' => 'yes'], $ben); act('attend', $posts[11], ['value' => 'maybe'], $dina);
act('feature', $posts[10], [], $cora);
act('start_chat', null, ['people' => [$ben->id], 'text' => 'Hello Ben! Do you still have tomato plants?'], $ada);

// Every kind with a life of its own
Setting::set('kinds', array_fill_keys(['course', 'lesson', 'quiz', 'product', 'job', 'goal', 'faq', 'term', 'quote', 'review'], true));
$album = act('publish', null, ['kind' => 'album', 'title' => 'One year in the garden', 'text' => 'A picture for every season, and some more.'], $cleo);
foreach (range(1, 8) as $n) { $photo = Idea::make('photo', ['title' => ['Snowdrops', 'First green', 'Tulips', 'Peonies', 'Roses', 'Dahlias', 'Asters', 'Frost'][$n - 1], 'place' => $album->id], $cleo); $photo->image = File::add(image(1200, 900, [[230, 236, 245], [200, 230, 200], [250, 220, 190], [240, 200, 220]][$n % 4], [[120, 150, 170], [80, 140, 90], [100, 140, 80], [90, 110, 80]][$n % 4], 16), "season$n.jpg", $cleo); $photo->save(); }
$collection = act('publish', null, ['kind' => 'collection', 'title' => 'Ideas to read in winter', 'text' => 'Everything I want to come back to when it snows.'], $dina);
foreach ([$posts[10], $posts[2], $question, $posts[3]] as $one) { act('collect', $one, ['into' => [$collection->id]], $dina); }
$course = act('publish', null, ['kind' => 'course', 'title' => 'Your first balcony garden', 'text' => 'Four short lessons, from the first pot to the first salad.', 'level' => 'start', 'order_of' => true], $ada);
foreach ([['Which pots?', 'Large ones. Small pots dry out before noon.'], ['Soil and compost', 'Two parts soil, one part compost, a handful of sand.'], ['Sowing', 'Not too deep: as deep as the seed is thick.'], ['Watering', 'In the morning, and never on the leaves.']] as $n => [$title, $text]) {
    $lesson = act('publish', null, ['kind' => 'lesson', 'title' => $title, 'text' => $text, 'place' => $course->id, 'quiz' => $n === 1 ? [['question' => 'How much compost?', 'answers' => "One half\n*One third\nNone"], ['question' => 'What belongs into the pot?', 'answers' => "*Soil\n*Compost\n*Sand\nCoffee cups"]] : []], $ada);
    if (! $n) { act('finish', $lesson, [], $ben); }
}
act('publish', null, ['kind' => 'quiz', 'title' => 'Do you know your herbs?', 'text' => 'Three questions, no prizes.', 'quiz' => [['question' => 'Which one is good for tea?', 'answers' => "*Mint\nIvy\nBox"], ['question' => 'Which ones like it dry?', 'answers' => "*Thyme\n*Rosemary\nBasil"], ['question' => 'Which one comes back every year?', 'answers' => "Basil\n*Chives"]]], $dina);
act('publish', null, ['kind' => 'product', 'title' => 'Twelve clay pots', 'price' => ['amount' => '24', 'currency' => 'EUR'], 'form' => 'collect', 'state_of' => 'used', 'text' => 'They have served me well.', 'pictures' => [File::add(image(1200, 900, [240, 220, 200], [170, 110, 80], 8), 'pots.jpg', $ben)]], $ben);
act('publish', null, ['kind' => 'job', 'title' => 'Gardener for the botanical garden', 'company' => 'City of Rome', 'hours' => 'part', 'text' => 'You like roses and people.', 'spot' => ['address' => 'Rome'], 'pay' => ['amount' => '1900', 'currency' => 'EUR'], 'per' => 'month'], $emil);
act('publish', null, ['kind' => 'goal', 'title' => 'A greenhouse for the school', 'goal' => ['amount' => '1200', 'currency' => 'EUR'], 'text' => 'The children want to grow their own lunch.'], $cora);
$many = act('publish', null, ['kind' => 'poll', 'title' => 'What do you drink in the garden?', 'options' => "Tea\nCoffee\nLemonade", 'many' => '1', 'own' => '1', 'secret' => '0', 'text' => ''], $fumi);
act('vote', $many, ['choice' => ['1', '3']], $ada); act('vote', $many, ['choice' => ['2']], $emil);
act('solved', $answer, [], $dina);
$grow = act('publish', null, ['kind' => 'sentence', 'text' => 'I grow {{what: roses | tomatoes | herbs | …}} in {{how much: pots}} and give them ___.', 'tags' => 'roses'], $ada);
foreach ([[$ben, 'tomatoes', 12, 'compost'], [$cleo, 'roses', 5, 'coffee grounds'], [$dina, 'herbs', 7, 'Compost'], [$emil, 'moss', 3, 'nothing but rain'], [$fumi, 'Roses', 20, 'compost']] as [$who, $what, $pots, $food]) { act('fill_in', $grow, ['said' => ['what' => $what, 'pots' => $pots, '3' => $food]], $who); }
$meet = act('publish', null, ['kind' => 'sentence', 'text' => 'I would like to learn {{what}} together with {{who}}, best on {{when}}, because {{why}}.'], $cleo);
act('fill_in', $meet, ['said' => ['what' => 'how to cut roses', 'who' => '@ada', 'when' => 'Saturday', 'why' => 'mine always look like a broom']], $fumi);
act('fill_in', $meet, ['said' => ['what' => 'grafting', 'when' => 'next week']], $ben);
act('publish', null, ['kind' => 'sentence', 'text' => 'My garden is best at ___.', 'place' => $space->id], $ben);
act('publish', null, ['kind' => 'sentence', 'text' => 'What nobody knows about my garden: ___', 'seen_by' => 'me'], $dina);
echo Db::value('SELECT COUNT(*) FROM {idea}'), " ideas\n";
