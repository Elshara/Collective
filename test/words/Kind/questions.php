<?php /* The questions of a format are built one after the other, each with its own values: asked, answered, changed, moved, taken away and there again. People who may not build learn nothing about them. */

require_once NF_APP_BASE . '/test/visit.php';
clear(); Idea::forget();
Setting::set('owner', olivia()->name);
Kind::blank();
Person::current(olivia());
$build = static fn (string $action, array $values, ?Person $as = null) => Action::run($action, null, $values, $as ?? olivia());
$build('shape', ['_form' => '1', 'title' => 'Seed', 'parts' => ['text'], 'display' => 'cards', 'sort' => 'newest', 'like' => 'post', 'does' => ['talk'], 'who' => 'member', 'sees' => 'each'])->isGood()  →  true
$asked = static function (): array { Person::current(ada()); $steps = array_keys(Wizard::of(Actions::get('publish'), [], ['kind' => 'seed'])->steps()); Person::current(olivia()); return $steps; };
$asked()  →  ['title', 'text']

// A number, one of several answers, and a list with a question of its own in each entry: each is there as soon as it has been said
$build('shape_question', ['kind' => 'seed', 'type' => 'number', 'ask' => 'How deep is it sown?'])->go  →  '/do/shape_question?kind=seed&question=how_deep_is_it_sown'
$build('shape_question', ['kind' => 'seed', 'type' => 'choice', 'ask' => 'How hard is it to grow?', 'options' => "Easy\nTricky"])->isGood()  →  true
$build('shape_question', ['kind' => 'seed', 'type' => 'rows', 'ask' => 'Which tools do you need?'])->isGood()  →  true
$build('shape_question', ['kind' => 'seed', 'in' => 'which_tools_do_you_need', 'type' => 'number', 'ask' => 'How many of them?'])->isGood()  →  true
$asked()  →  ['title', 'text', 'how_deep_is_it_sown', 'how_hard_is_it_to_grow', 'which_tools_do_you_need']
[str_contains(visit('/do/publish?kind=seed&step=how_deep_is_it_sown', ada())[1], 'How deep is it sown?'), str_contains(visit('/do/publish?kind=seed&step=how_hard_is_it_to_grow', ada())[1], 'Tricky')]  →  [true, true]

// Somebody answers them, and everybody sees it
$hard = array_search('Easy', Field::asked('seed')['how_hard_is_it_to_grow']->options(), true);
$bean = Action::run('publish', null, ['kind' => 'seed', 'title' => 'Bean', 'how_deep_is_it_sown' => '3', 'how_hard_is_it_to_grow' => $hard, 'which_tools_do_you_need' => [['what' => 'Spade', 'how_many_of_them' => '2']]], ada());
[$bean->isGood(), $bean->problems]  →  [true, []]
$page = static fn () => html_entity_decode(strip_tags(visit(Idea::get($bean->made->id)->url(), Person::guest())[1]), ENT_QUOTES);
[str_contains($page(), 'How deep is it sown?'), str_contains($page(), 'Easy'), str_contains($page(), 'Spade')]  →  [true, true, true]

// What a question is like is set value by value: it has to be answered, it comes first, and its answers are written differently
$set = static fn (string $question, array $values) => $build('shape_question', ['kind' => 'seed', 'question' => $question] + $values)->isGood();
[$set('how_deep_is_it_sown', ['needed' => 'must']), $set('how_deep_is_it_sown', ['after' => 'title']), $set('how_hard_is_it_to_grow', ['options' => "Easy!\nTricky\nOnly for the patient"])]  →  [true, true, true]
$asked()  →  ['title', 'how_deep_is_it_sown', 'text', 'how_hard_is_it_to_grow', 'which_tools_do_you_need']
array_keys(Action::run('publish', null, ['kind' => 'seed', 'title' => 'Pea'], ada())->problems)  →  ['how_deep_is_it_sown']
[str_contains($page(), 'Easy!'), count(Field::asked('seed')['how_hard_is_it_to_grow']->options())]  →  [true, 3]

// It is asked only in some cases
$set('which_tools_do_you_need', ['when' => [['field' => 'how_hard_is_it_to_grow', 'is' => 'is', 'value' => 'tricky']]])  →  true
$asked()  →  ['title', 'how_deep_is_it_sown', 'text', 'how_hard_is_it_to_grow']

// Another kind of answer: what has been answered is taken over
$set('how_deep_is_it_sown', ['type' => 'line'])  →  true
$row = Db::row('SELECT * FROM {job} WHERE url = \'collective:turn\' ORDER BY id LIMIT 1');
Job::work('turn', (array) json_decode((string) $row['body'], true)); Idea::forget();
$deep = array_values(array_filter(array_keys(Field::asked('seed')), static fn ($name) => str_starts_with($name, 'how_deep')))[0];
[$deep, Idea::get($bean->made->id)->$deep]  →  ['how_deep_is_it_sown_2', '3']

// Taken away, it is not asked and not shown any more; taken back, everything is there again
$gone = $build('drop_question', ['kind' => 'seed', 'question' => 'how_hard_is_it_to_grow']);
[$gone->isGood(), str_contains($page(), 'How hard is it to grow?'), in_array('how_hard_is_it_to_grow', $asked(), true)]  →  [true, false, false]
Action::run('undo', null, ['step' => $gone->step], olivia())->isGood()  →  true
[str_contains($page(), 'Easy!'), in_array('how_hard_is_it_to_grow', $asked(), true)]  →  [true, true]
[$build('drop_question', ['kind' => 'photo', 'question' => 'image'])->isGood(), $build('drop_question', ['kind' => 'seed', 'question' => 'nonsense'])->isGood()]  →  [false, false]

// Who may not build is told so, and nothing about what is there
[$build('shape_question', ['kind' => 'seed', 'type' => 'line', 'ask' => 'Why?'], ada())->isGood(), $build('drop_question', ['kind' => 'seed', 'question' => $deep], ben())->isGood(), $build('shape', ['kind' => 'person', 'parts' => []], ada())->isGood()]  →  [false, false, false]
$says = static fn (Person $person, string $path): array => [visit($path, $person)[0], trim(preg_replace('/\s+/', ' ', strip_tags((string) preg_replace('~^.*<main[^>]*>|</main>.*$~s', '', visit($path, $person)[1]))))];
$same = static fn (Person $person): array => array_values(array_unique(array_map('json_encode', array_map(static fn ($path) => $says($person, $path), ["/do/shape_question?kind=seed&question=$deep", '/do/shape_question?kind=seed&question=nonsense', '/do/shape_question?kind=nonsense', '/do/shape_question?kind=seed']))));
[count($same(ada())), count($same(Person::guest())), $says(ada(), '/do/shape_question?kind=seed')[0]]  →  [1, 1, 403]

// Profiles are built in the same way. What has to be answered is asked of everybody, also of those who have been here before
$build('shape', ['kind' => 'person', 'parts' => ['city']])->isGood()  →  true
$build('shape_question', ['kind' => 'person', 'type' => 'line', 'ask' => 'What do you grow?'])->isGood()  →  true
Person::current(ada());
array_keys(Actions::get('introduce')->fields([], []))  →  ['city', 'what_do_you_grow']
Action::run('introduce', null, ['city' => 'Leeds', 'what_do_you_grow' => 'Beans'], ada())->isGood()  →  true
[str_contains(visit(ada()->url(), Person::guest())[1], 'Beans'), str_contains(visit('/', ben())[1], 'What do you grow?')]  →  [true, false]
$build('shape_question', ['kind' => 'person', 'question' => 'what_do_you_grow', 'needed' => 'must'])->isGood()  →  true
[str_contains(visit('/', ben())[1], 'What do you grow?'), str_contains(visit('/', ada())[1], 'What do you grow?')]  →  [true, false]
