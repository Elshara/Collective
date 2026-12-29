<?php
/**
 * A small network with something of everything, for tests that need more than one idea: people who follow each other,
 * spaces, posts with pictures, comments, an event, a poll with votes, an album, a video, a course, a question with its solution,
 * a kind of its own, a project with steps, and ideas that only some may see.
 */
namespace Collective;

function world(): array {
    if (! Kind::used()) { Setting::set('kinds', null); } // a new network has no formats yet, and this one has something of everything
    [$olivia, $cora, $ada, $ben] = [olivia(), cora(), ada(), ben()];
    foreach (['name' => 'Garden Friends', 'description' => 'We grow ideas', 'look' => ['theme' => 'berry'], 'joining' => 'ask'] as $name => $value) { Setting::set($name, $value); }
    $file = static function (Person $person, string $name, int $width = 320, int $height = 200): array {
        Person::current($person);
        $kept = File::add(picture($width, $height), $name, $person);
        Person::current(null);
        return $kept + ['alt' => 'A picture of ' . pathinfo($name, PATHINFO_FILENAME)];
    };
    $ada->set(['title' => 'Ada Lovewell', 'text' => '<p>I grow <b>roses</b>.</p>', 'pronouns' => 'she/her', 'country' => 'IT', 'web' => 'https://ada.example/', 'tags' => ['roses', 'bees'], 'avatar' => $file($ada, 'ada.png', 90, 90)]);
    $ada->quiet = true;
    $ada->save();
    $kind = Idea::make('kind', ['name' => 'recipe', 'title' => 'Recipe', 'plural' => 'Recipes', 'text' => '', 'fields' => [['name' => 'minutes', 'title' => 'Minutes', 'type' => 'number', 'required' => true], ['name' => 'steps', 'title' => 'Steps', 'type' => 'lines'], ['name' => 'stage', 'title' => 'Stage', 'type' => 'choice', 'options' => ['raw' => 'Raw', 'ready' => 'Ready']]], 'on' => true], $cora);
    $kind->state = 'public';
    $kind->save();
    $space = make('space', ['name' => 'roses', 'title' => 'Rose growers', 'text' => '<p>We meet.</p>', 'joining' => 'ask', 'questions' => ['Why?']], $ada);
    foreach ([[$ben, 'guide'], [$cora, '']] as [$person, $role]) { Link::add($person->id, 'member', $space->id, $role); }
    $album = make('album', ['title' => 'Summer', 'text' => ''], $ada);
    $photos = [];
    foreach (['Red', 'White', 'Yellow'] as $n => $title) { $photos[] = make('photo', ['title' => $title, 'image' => $file($ada, strtolower($title) . '.png', 300 + $n, 200), 'place' => $album->id, 'position' => 3 - $n], $ada); }
    $article = make('article', ['title' => 'How to cut roses', 'text' => '<p>With <b>care</b>. See <a href="' . $photos[0]->url() . '">this photo</a> by <a href="/@ada" class="mention">@ada</a>.</p><p><img src="' . $photos[1]->image['url'] . '" alt="White one" width="301" height="200"></p>', 'summary' => 'Cutting made easy', 'cover' => $file($ada, 'cover.png', 640, 300), 'tags' => ['roses', 'how to'], 'published' => 1700000000], $ada);
    $post = make('post', ['title' => '', 'text' => '<p>The first #roses are out! 🌹 Ünïcödé &amp; &lt;signs&gt;</p>', 'files' => [$file($ada, 'one.png'), $file($ada, 'two.png')], 'place' => $space->id, 'tags' => ['roses'], 'pinned' => true, 'published' => 1700100000], $ada);
    $comment = make('comment', ['parent' => $post->id, 'text' => '<p>Lovely!</p>', 'published' => 1700100100], $ben);
    $answer = make('comment', ['parent' => $comment->id, 'text' => '<p>Thank you, Ben.</p>', 'published' => 1700100200], $ada);
    $film = $file($ada, 'Sowing.png', 400, 225);
    Person::current($ada);
    $film = File::note(File::add(file_called("\0\0\0\x18ftypisom\0\0\0\0isommp42A film about sowing", 'Sowing.mp4')->path, 'Sowing.mp4', $ada), ['duration' => 75.4, 'width' => 1920, 'height' => 1080, 'poster' => $film['url']]);
    Person::current(null);
    $video = make('video', ['title' => 'Sowing', 'from' => 'file', 'video' => $film, 'text' => ''], $ada);
    $event = make('event', ['title' => 'Open garden', 'text' => '<p>Cake.</p>', 'time' => ['from' => 1800000000, 'to' => 1800010000], 'where' => 'spot', 'spot' => ['address' => 'Via dei Fiori 12, Rome', 'latitude' => 41.9, 'longitude' => 12.5], 'seats' => 30], $ada);
    $poll = make('poll', ['title' => 'Which colour?', 'text' => '', 'options' => ['Red', 'White', 'Yellow'], 'many' => true], $ben);
    $question = make('question', ['title' => 'Why do they wither?', 'text' => '<p>Mine do.</p>'], $ben);
    $solution = make('comment', ['parent' => $question->id, 'text' => '<p>Water them.</p>'], $ada);
    $note = make('note', ['title' => 'Tools', 'text' => '<p>Knife</p>'], $cora);
    $under = make('note', ['title' => 'Knives', 'text' => '<p>Sharp ones. Back to <a href="' . $note->url() . '">Tools</a>.</p>', 'place' => $note->id], $cora);
    $collection = make('collection', ['title' => 'Best of', 'text' => ''], $ben);
    foreach ([$article, $photos[2], $event] as $n => $one) { Link::add($collection->id, 'holds', $one->id, '', $n + 1); }
    $course = make('course', ['title' => 'First steps', 'text' => '<p>Four lessons.</p>'], $ada);
    $lesson = make('lesson', ['title' => 'Pots', 'text' => '<p>Large ones.</p>', 'place' => $course->id, 'position' => 1], $ada);
    $project = make('project', ['title' => 'A pond', 'text' => '<p>For the frogs.</p>', 'open' => 'members'], $ada);
    $done = make('step', ['title' => 'Dig the hole', 'text' => '', 'place' => $project->id, 'position' => 1, 'done' => 1700200000, 'helpers' => [$ben->id]], $ada);
    $step = make('step', ['title' => 'Fill it with water', 'text' => '', 'place' => $project->id, 'position' => 2, 'ends' => 1800020000, 'helpers' => [$ada->id, $ben->id]], $ada);
    $product = make('product', ['title' => 'Cuttings', 'text' => '<p>Fresh</p>', 'price' => ['amount' => '5.50', 'currency' => 'EUR'], 'deal' => 'sell'], $ben);
    $recipe = make('recipe', ['title' => 'Rose jam', 'text' => '<p>Stir.</p>', 'minutes' => 40, 'steps' => ['Pick', 'Cook']], $ada);
    $sentence = make('sentence', ['title' => '', 'text' => '<p>I grow {{what: roses | moss | …}} with {{who}} in ___.</p>'], $ada);
    Person::current($ada);
    $own = Action::run('fill_in', $sentence, ['said' => ['what' => 'roses', 'who' => '@ben', '3' => $photos[0]->url()]], $ada)->made;
    Person::current($ben);
    $filled = Action::run('fill_in', $sentence, ['said' => ['what' => 'daisies', 'who' => '@cora', '3' => $photos[0]->url()]], $ben)->made;
    Person::current(null);
    $shared = make('post', ['title' => '', 'text' => '<p>Read this</p>', 'shared' => $article->id], $ben);
    $secret = make('post', ['title' => 'Only for followers', 'audience' => 'followers'], $ada);
    $invited = make('post', ['title' => 'Only for Ben', 'audience' => 'people'], $ada);
    $draft = make('article', ['title' => 'Not finished', 'state' => 'draft'], $ada);
    $hidden = make('post', ['title' => 'Hidden by Cora', 'state' => 'hidden', 'why' => 'Advertising'], $ben);
    $page = make('page', ['name' => 'rules', 'title' => 'Our rules', 'text' => '<p>Be kind.</p>'], $olivia);
    // A page that is made of parts: a list, something that exists, and a text, in an order that is not the one of their making
    $welcome = make('page', ['title' => 'Welcome', 'text' => ''], $olivia);
    $line = make('text', ['text' => '<p>Bring <b>cake</b>.</p>', 'place' => $welcome->id, 'audience' => ''], $olivia);
    $list = make('view', ['title' => 'Newest articles', 'place' => $welcome->id, 'audience' => '', 'view' => ['kinds' => ['article'], 'sort' => 'newest', 'size' => 5]], $olivia);
    $welcome->add($article);
    $welcome->order([$list->id, $article->id, $line->id]);
    // Buttons: on this page, one that opens another page and one that saves something; and one that stands on every recipe
    $way = make('action', ['title' => 'What we have agreed on', 'text' => '', 'does' => 'open', 'opens' => "idea:$page->id", 'place' => $welcome->id, 'audience' => ''], $olivia);
    $keep = make('action', ['title' => 'Save this article', 'text' => '', 'does' => 'act', 'with' => $article->id, 'deed' => 'save', 'place' => $welcome->id, 'audience' => ''], $olivia);
    $one = make('action', ['title' => 'Look at the pond', 'text' => '', 'does' => 'open', 'opens' => 'one', 'with' => $project->id, 'style' => 'main', 'place' => $welcome->id, 'audience' => ''], $olivia);
    $cooked = make('action', ['title' => 'It is ready', 'text' => '', 'does' => 'set', 'sets' => 'stage', 'value' => 'ready', 'lends' => true, 'kinds' => ['recipe']], $olivia);
    $tried = make('action', ['title' => 'I have tried it', 'text' => '', 'does' => 'keep', 'after' => 'Tried', 'kinds' => ['recipe', 'person']], $olivia);
    // Toolbars: links at the end of every page, a row on every page, one on a page, and what Ada has put together for herself: a menu with a toolbar inside of it
    $foot = make('toolbar', ['text' => '', 'title' => 'About us', 'stands' => 'foot', 'entries' => [['what' => "idea:$page->id"], ['what' => 'kind:person', 'title' => 'Who is here']]], $olivia);
    $row = make('toolbar', ['text' => '', 'title' => 'Garden tools', 'stands' => 'top', 'entries' => [['what' => 'menu:file/new'], ['what' => 'page:search', 'title' => 'Look for seeds', 'keys' => 'Alt+Shift+S'], ['what' => '-'], ['what' => 'deed:like'], ['what' => 'deed:edit']]], $olivia);
    $beside = make('toolbar', ['text' => '', 'title' => 'What you can do here', 'place' => $welcome->id, 'style' => 'pictures', 'audience' => '', 'entries' => [['what' => 'add:post', 'title' => 'Write to us'], ['what' => 'page:discover', 'title' => 'Look around']]], $olivia);
    $inner = make('toolbar', ['text' => '', 'title' => 'Often used', 'stands' => 'inside', 'entries' => [['what' => 'do:shape_me?step=tone'], ['what' => 'page:me?tab=saved', 'keys' => 'G']]], $ada);
    $menu = make('toolbar', ['text' => '', 'title' => 'My garden', 'stands' => 'menu', 'entries' => [['what' => "idea:$inner->id"], ['what' => 'kind:recipe'], ['what' => 'deed:pin'], ['what' => "deed:n$cooked->id"]]], $ada);
    foreach ([[$ada, 'follows', $ben], [$ben, 'follows', $ada], [$ben, 'follows', $space], [$ben, 'likes', $post, '❤️'], [$cora, 'likes', $post, '👍'], [$cora, 'likes', $comment, '😀'], [$ben, 'saves', $article], [$ada, 'voted', $poll, '1,3'], [$cora, 'voted', $poll, '1'], [$ben, 'attends', $event, 'yes', 2], [$cora, 'attends', $event, 'maybe'],
        [$cora, 'rates', $recipe, '', 4], [$ada, 'blocks', $cora], [$ben, 'reports', $post, 'spam'], [$invited, 'invites', $ben], [$shared, 'shares', $article], [$ben, 'finished', $lesson], [$ben, "n$tried->id", $recipe]] as [$source, $relation, $target, $value, $number]) { Link::add($source->id, $relation, $target->id, (string) $value, $number); }
    Idea::keep($question, 'solution', $solution->id);
    Idea::keep($solution, 'accepted', true);
    foreach ([$article, $post] as $idea) { $idea->text = Markup::clean($idea->text); $idea->save(); }
    $all = compact('space', 'album', 'article', 'post', 'comment', 'answer', 'video', 'event', 'poll', 'question', 'solution', 'note', 'under', 'collection', 'course', 'lesson', 'project', 'done', 'step', 'product', 'recipe', 'sentence', 'own', 'filled', 'shared', 'secret', 'invited', 'draft', 'hidden', 'page', 'welcome', 'line', 'list', 'way', 'keep', 'one', 'cooked', 'tried', 'foot', 'row', 'beside', 'inner', 'menu');
    foreach ([...$photos, ...array_values($all), $ada, $ben, $cora] as $idea) { $idea->recount(); }
    return $all;
}
