<?php /* Every action that changes something is done in the test world and taken back. Then everything is as it was. */

require_once NF_APP_BASE . '/test/world.php';
$all = world();
extract($all, EXTR_PREFIX_ALL, 'w');
$chosen = ['audience' => '', 'tags' => []];

// Everything that is there, apart from when it has been changed last, how often, and what is only remembered: for speed, or which
// questions a format has asked before, see Kind/keepApart.php
$state = static function (): array {
    $ideas = $links = [];
    foreach (Db::all('SELECT * FROM {idea} ORDER BY id') as $row) {
        $data = (array) json_decode((string) $row['data'], true);
        ksort($data);
        $ideas[(int) $row['id']] = array_diff_key($row, array_flip(['id', 'data', 'changed', 'revision', 'active', 'score', 'views'])) + array_diff_key($data, ['edited' => 1, '_had' => 1]);
    }
    foreach (Db::all('SELECT source, relation, target, value, number, data FROM {link} WHERE relation <> \'reads\' ORDER BY source, relation, target') as $row) { $links["$row[source] $row[relation] $row[target]"] = json_encode([$row['value'], $row['number'] === null ? null : (float) $row['number'], $row['data']]); }
    return ['ideas' => $ideas, 'links' => $links, 'values' => Db::pairs('SELECT CONCAT_WS(\' \', idea, field, position), CONCAT_WS(\' \', text, number) FROM {idea_value} ORDER BY idea, field, position'), 'settings' => \Collective_Settings::startingWith('')];
};
$different = static function (array $was, array $is): array {
    $found = [];
    foreach ($is['ideas'] as $id => $row) {
        // What was made is in the bin now; tags stay, even if nothing has them
        if (! isset($was['ideas'][$id])) { if ($row['state'] !== 'deleted' && $row['kind'] !== 'tag') { $found[] = "$row[kind] $id is still there"; } continue; }
        foreach (array_keys($row + $was['ideas'][$id]) as $name) { if (json_encode($row[$name] ?? null) !== json_encode($was['ideas'][$id][$name] ?? null)) { $found[] = "$row[kind] $id $name: " . json_encode($was['ideas'][$id][$name] ?? null) . ' > ' . json_encode($row[$name] ?? null); } }
    }
    $isNew = static fn (string $key) => ! isset($was['ideas'][(int) strtok($key, ' ')]) || preg_match('/(\d+)$/', $key, $match) && ! isset($was['ideas'][(int) $match[1]]);
    foreach (['links', 'values', 'settings'] as $part) {
        foreach (array_keys($is[$part] + $was[$part]) as $key) { if (($is[$part][$key] ?? null) !== ($was[$part][$key] ?? null) && ($part === 'settings' || ! $isNew($key))) { $found[] = "$part $key: " . json_encode($was[$part][$key] ?? null) . ' > ' . json_encode($is[$part][$key] ?? null); } }
    }
    return $found;
};
// Does something, takes it back, does it again and takes that back, and says each time what is not as it was
$tried = [];
$back = static function (Person $person, string $name, Idea|array|null $about, array $values = []) use ($state, $different, &$tried): array {
    $before = $state();
    Person::current($person);
    $outcome = Action::run($name, $about, $values, $person);
    if (! $outcome->isGood()) { return ["$name did not work: $outcome->message " . json_encode($outcome->problems)]; }
    if ($outcome->step === null) { return ["$name cannot be taken back"]; }
    $after = $state();
    if (! $different($before, $after) && ! $outcome->made) { return ["$name has changed nothing"]; }
    $found = [];
    foreach (['taken back' => $before, 'done again' => $after, 'taken back once more' => $before] as $how => $then) {
        $outcome = Action::run('undo', null, ['step' => $outcome->step], $person);
        if (! $outcome->isGood()) { $found[] = "$name was not $how: $outcome->message " . json_encode($outcome->refused); break; }
        foreach ($different($then, $state()) as $line) { $found[] = "$name $how: $line"; }
        // Many at once are taken back once
        if ($outcome->step === null) { break; }
    }
    Person::current(null);
    $tried[$name] = true;
    return $found;
};
Setting::set('joining', 'everyone');

// Words and values
$back(ada(), 'edit', $w_article, ['title' => 'New title', 'text' => 'Something else', 'summary' => ''] + $chosen)  →  []
$back(ada(), 'edit', $w_event, ['title' => 'Later', 'time' => ['from' => 1900000000, 'to' => 1900010000], 'where' => 'online', 'online' => 'https://meet.example/'] + $chosen)  →  []
$back(cora(), 'tag', $w_post, ['add' => 'garden', 'remove' => 'roses'])  →  []
$back(cora(), 'change', [$w_article, $w_post], ['field' => 'tags', 'value' => ['x']])  →  []
$back(ada(), 'cowrite', $w_article, ['people' => [ben()->id]])  →  []
$back(ada(), 'give', $w_article, ['person' => ben()->id])  →  []
$back(ada(), 'convert', $w_article, ['kind' => 'post'])  →  []
$back(cora(), 'convert', $w_comment, ['kind' => 'post'])  →  []

// What can be pressed and lifted
$back(ada(), 'pin', $w_article)  →  []
$back(ada(), 'lock', $w_article)  →  []
$back(cora(), 'feature', $w_article)  →  []
$back(cora(), 'verify', $w_space)  →  []
$back(ada(), 'tick', $w_step)  →  []
$back(ada(), 'tick', $w_done, ['state' => 'off'])  →  []
$back(ben(), 'help', $w_step)  →  []
$back(cora(), 'like', [$w_article, $w_photo ?? $w_event], ['state' => 'on'])  →  []
$back(cora(), 'like', [$w_post, $w_comment], ['state' => 'off'])  →  []

// Where it is
$back(ada(), 'move', $w_event, ['place' => $w_space->id])  →  []
$back(ada(), 'move', $w_lesson, ['place' => null])  →  []
$back(ada(), 'collect', $w_article, ['new' => 'Another one', 'as' => 'folder'])  →  []
$back(ada(), 'attach', $w_article, ['new' => 'Pictures for it', 'as' => 'album'])  →  []
$back(ben(), 'take_out', $w_article, ['in' => $w_collection->id])  →  []
$first = Idea::get($w_album->held()[0]);
$back(ada(), 'take_out', $first, ['in' => $w_album->id])  →  []
$back(ada(), 'arrange', $first, ['turn' => 'last'])  →  []
$back(ben(), 'arrange', $w_event, ['in' => $w_collection->id, 'turn' => 'first'])  →  []

// What is new
$back(ada(), 'publish', null, ['kind' => 'post', 'text' => 'Hello #garden and @ben'] + $chosen)  →  []
$back(ada(), 'publish', null, ['kind' => 'post', 'text' => 'Hello', 'state' => 'draft'] + $chosen)  →  []
$back(ada(), 'reply', $w_question, ['text' => 'And give them shade'])  →  []
$back(ada(), 'reply', $w_comment, ['text' => 'Indeed'])  →  []
$back(cora(), 'fill_in', $w_sentence, ['said' => ['what' => 'moss', 'who' => '@ben', '3' => 'Rome']])  →  []
$back(ada(), 'copy', $w_article)  →  []
$back(ada(), 'keep_template', $w_article, ['title' => 'Long texts'])  →  []
$back(olivia(), 'shape', null, ['title' => 'Tasting', 'parts' => ['text', 'new_money'], 'display' => 'cards', 'sort' => 'newest', 'like' => 'event', 'does' => ['talk'], 'who' => 'member', 'sees' => 'each', 'words' => 'Wine from the south'])  →  []
$back(olivia(), 'shape', null, ['kind' => 'person', 'parts' => ['avatar', 'text'], 'display' => 'cards', 'sort' => 'newest'])  →  []
$back(olivia(), 'shape_network', null, ['name' => 'Seeds', 'theme' => 'moss', 'language' => 'en', 'description' => 'people who swap seeds', 'privacy' => 'members', 'joining' => 'everyone'])  →  []
$back(olivia(), 'empty_shelf', null)  →  []
$back(cora(), 'share', $w_article, ['text' => 'Look'])  →  []
$back(cora(), 'start_chat', null, ['people' => [ben()->id], 'text' => 'Hello'])  →  []
$back(ben(), 'write', ada(), ['text' => 'Hello'])  →  []

// Answers and votes
$back(ben(), 'attend', $w_event, ['value' => 'no'])  →  []
$back(ada(), 'vote', $w_poll, ['choice' => ['2']])  →  []
$back(ada(), 'rate', $w_product, ['stars' => 4])  →  []
$back(ben(), 'solved', $w_solution)  →  []

// A button that somebody has built, and that changes a value
$back(ben(), "n$w_cooked->id", $w_recipe)  →  []

// Toolbars
$back(olivia(), 'put_in', $w_row, ['what' => 'page:discover'])  →  []
$back(olivia(), 'put_in', $w_row, ['what' => 'deed:like'])  →  []
$back(ada(), 'put_away', $w_row)  →  []
$back(ben(), 'put_at_hand', null, ['what' => 'page:discover'])  →  []

// Putting together and taking apart
$other = make('question', ['title' => 'Why do they fall?', 'text' => '<p>All of them</p>', 'tags' => ['roses']], ben()); $reply = make('comment', ['parent' => $other->id, 'text' => '<p>Autumn</p>'], ada()); $deeper = make('comment', ['parent' => $reply->id, 'text' => '<p>Oh</p>'], ben()); Link::add(ada()->id, 'likes', $other->id, '❤️'); Link::add(cora()->id, 'likes', $other->id, '❤️'); Link::add(ada()->id, 'likes', $w_question->id, '👍'); foreach ([$other, $reply, $deeper, $w_question] as $one) { $one->recount(); }
$back(cora(), 'merge', [$w_question, $other], ['texts' => true])  →  []
$back(cora(), 'split', [$reply], ['title' => 'About autumn', 'kind' => 'question'])  →  []

// Looking after others
$back(cora(), 'hide', $w_post, ['why' => 'Advertising'])  →  []
$back(cora(), 'settle', $w_post)  →  []
$back(ben(), 'delete', $w_poll)  →  []
$back(cora(), 'delete', [$w_article, $w_event])  →  []
$back(cora(), 'restore', $w_hidden)  →  []
$back(ada(), 'release', $w_draft)  →  []
$back(cora(), 'suspend', ben(), ['why' => 'Advertising', 'posts' => true])  →  []
$back(olivia(), 'role', ben(), ['role' => 'moderator'])  →  []

// Belonging
$back(ada(), 'appoint', ben(), ['place' => $w_space->id, 'as' => 'host'])  →  []
$back(ada(), 'refuse', ben(), ['place' => $w_space->id])  →  []
$dina = person_called('dina');
$back($dina, 'join', $w_space, ['answer1' => 'Because'])  →  []
$back($dina, 'follow', [ada(), ben()], ['state' => 'on'])  →  []
$back(ben(), 'leave', $w_space)  →  []
Link::add($dina->id, 'asks', $w_space->id, '', null, ['answers' => ['Because']]);
$back(ada(), 'accept', $dina, ['place' => $w_space->id])  →  []
$back(ada(), 'appoint_member', null, ['place' => $w_space->id, 'person' => $dina->id, 'as' => 'guide'])  →  []
$back(ada(), 'invite', $w_event, ['people' => [ben()->id]])  →  []

// For oneself
$back(ada(), 'finish', $w_lesson)  →  []
$back(ben(), 'mute', cora())  →  []
$back(ben(), 'block', ada())  →  []
$back(ben(), 'report', $w_article, ['why' => 'spam'])  →  []
$back(ada(), 'set_own_look', ada(), ['theme' => 'ink'])  →  []
$chat = Chat::between([ada(), ben()]);
$back(ada(), 'write_message', $chat, ['text' => 'Hello'])  →  []

// More for those who look after others
$waiting = make('post', ['state' => 'waiting', 'text' => '<p>May I?</p>'], $dina);
$back(cora(), 'approve', $waiting)  →  []
$back(cora(), 'replace', [$w_article, $w_note], ['find' => 'e', 'by' => 'E'])  →  []
Action::run('suspend', $dina, ['posts' => true], cora());
$back(cora(), 'readmit', $dina)  →  []

// The network itself
$back(olivia(), 'set_look', null, ['theme' => 'ink'])  →  []
$back(olivia(), 'configure', null, ['page' => 'network', 'name' => 'Another name'])  →  []
$back(olivia(), 'switch_kind', null, ['kind' => 'photo', 'state' => 'off'])  →  []
$back(olivia(), 'set_rules', null, ['role' => 'member', 'kind' => '*', 'what' => 'pin', 'verdict' => 'allow'])  →  []
$back(ada(), 'set_space_rules', $w_space, ['role' => 'insider', 'kind' => '*', 'what' => 'pin', 'verdict' => 'allow'])  →  []
$back(cora(), 'shape', null, ['kind' => 'recipe', 'title' => 'Dish', 'plural' => 'Dishes'])  →  []
$back(cora(), 'shape', null, ['kind' => 'person', 'parts' => ['city', 'tags']])  →  []
$back(cora(), 'shape_question', null, ['kind' => 'recipe', 'type' => 'number', 'ask' => 'For how many people?'])  →  []
$back(cora(), 'shape_question', null, ['kind' => 'photo', 'question' => 'spot', 'ask' => 'Where was that?', 'needed' => 'must', 'after' => '-'])  →  []
Action::run('shape_question', null, ['kind' => 'recipe', 'type' => 'number', 'ask' => 'For how many people?'], cora())->isGood()  →  true
$back(cora(), 'shape_question', null, ['kind' => 'recipe', 'question' => 'for_how_many_people', 'type' => 'line'])  →  []
$back(cora(), 'drop_question', null, ['kind' => 'recipe', 'question' => 'for_how_many_people'])  →  []
$back(cora(), 'drop_question', null, ['kind' => 'photo', 'question' => 'spot'])  →  []

// Nothing that can be taken back is missing here. The rest is about somebody's own account, a letter that has gone out, or a button that is just pressed again
array_values(array_diff(array_keys(array_filter(Actions::all(), static fn ($action) => ! $action->silent && ! $action->isFinal && ($action->can('do') || $action->relation && $action->group !== 'react'))), array_keys($tried)))  →  []
