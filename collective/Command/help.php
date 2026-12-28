<?php
namespace Collective;

/**
 * Explains the commands: all of them in a few lines, everything of one sort ("actions", "lists"), or one of them with every
 * question that it has.
 *
 *     Person::current(ada());
 *     str_contains(Command::help(), 'help actions')  →  true
 *     [str_contains(Command::help(['actions']), '  like  '), str_contains(Command::help(['actions']), 'sign-in')]  →  [true, false]
 *     str_contains(Command::help(['lists']), '  photos  ')  →  true
 *     [str_contains(Command::help(['event']), '--time  When?'), str_contains(Command::help(['publish', 'event']), '--time  When?')]  →  [true, true]
 *     [str_contains(Command::help(['photos']), 'newest'), str_contains(Command::help(['photos']), '--tags')]  →  [true, true]
 *     Command::help(['nonsense'])  →  throws
 *     make('post', ['title' => 'My diary', 'audience' => 'me'], ada());
 *     str_contains(Command::help(['My diary'], ada()), 'My diary')  →  true
 *     Command::help(['My diary'], ben())  →  throws
 */
return function (array $words = [], ?Person $person = null): string {
    $person ??= Person::current();
    $before = Terminal::$before;
    $dash = static fn (string $name) => strtr($name, '_', '-');
    $table = static function (array $rows): string {
        $lines = [];
        foreach ($rows as [$name, $says]) { $lines[] = "  $name  $says"; }
        return implode("\n", $lines);
    };
    $topic = strtolower($words[0] ?? '');
    $forms = static fn (array $for) => implode(', ', ['numbers', ...array_keys(array_filter(Formats::all(), static fn ($format) => array_intersect((array) $format->for, $for)))]);
    $format = Kind::example();
    [$list, $one] = [$format->address, $dash($format->name)];
    if ($topic === '' || $topic === 'help') {
        $all = [
            t('See something') => [[$list, t('a list; “help lists” names all of them')], ["$list --words=roses --sort=popular", t('filtered and sorted')], ['17', t('one idea, by its number, its address, or its title in quotation marks')], ['/manage/system', t('any page of the network, as a text')]],
            t('Do something') => [["$one \"The roses are out\"", t('something new: {list}', ['list' => implode(', ', array_map($dash, array_slice(array_keys(Kind::offered() ?: ['page' => 1]), 0, 4))) . ' …'])], ['like 17', t('something with an idea; “help actions” names everything')], ['tag 17 18 --add=roses', t('with several at once')], ['undo', t('takes back what was done last')]],
            t('More') => [['as ada like 17', t('as somebody else')], ["$list as csv", t('in another form: {list}', ['list' => $forms(['export', 'feed'])])], ["$list as numbers | {$before}tag - --add=roses", t('“-” takes what the command before has found')], ["help $one", t('every question of something')]],
        ];
        $text = [Setting::get('name') . '. ' . t('You are {name}.', ['name' => $person->title]) . ($before === '' ? '' : ' ' . t('Each of these stands behind “{command}”.', ['command' => trim($before)]))];
        foreach ($all as $title => $rows) { $text[] = "$title\n" . $table($rows); }
        return implode("\n\n", $text) . ($before === '' ? '' : "\n\n" . t('Without anything behind it, it asks what you want to do.'));
    }
    if ($topic === 'actions') {
        $groups = array_fill_keys(['make', 'use', 'react', 'manage', 'people', 'members', 'moderate', 'safety', 'account', 'network'], []);
        foreach (Command::possible($person) as $action) {
            $about = t((string) $action->about);
            $groups[(string) $action->group][] = [$dash($action->name), $action->called('Do') . ($about === '' ? '' : ". $about")];
        }
        $groups = array_filter($groups);
        return implode("\n\n", array_map(static fn ($group, $rows) => Rule::group($group) . "\n" . $table($rows), array_keys($groups), $groups)) . "\n\n" . t('“help like” says more about one of them.');
    }
    if ($topic === 'lists') {
        $rows = [];
        foreach (Kind::used() as $kind) { $rows[] = [$kind->address, $kind->called('Section')]; }
        foreach ([...(Kind::isOn(Kinds::get('space')) ? ['space'] : []), 'person', 'tag'] as $name) { $rows[] = [Kinds::get($name)->address, Kinds::get($name)->called('Section')]; }
        foreach (['discover', 'search', 'me', 'notices', 'manage'] as $name) { $rows[] = [$name, t((string) Pages::get($name)->title)]; }
        return t('Lists and pages') . "\n" . $table($rows) . "\n\n" . t('Any other page can be opened with its address, such as {address}.', ['address' => '/manage/system']) . ' ' . t('“help {list}” says how a list can be filtered and sorted.', ['list' => $list]);
    }
    $command = Command::read($words);
    $means = Command::means($command->word);
    if (! $means || $means instanceof Idea && ! $person->sees($means)) { throw new Problem(t('Nothing here is called “{word}”.', ['word' => $command->word]) . ' ' . t('“help” shows what there is.'), '', 404); }
    if ($means instanceof Page) {
        $view = $means->view();
        if (! $view) { return t('This page can be read as a text: {command}', ['command' => $before . $command->word]); }
        $rows = [['--words', t('Words that it contains')], ['--sort', t('One of these: {list}', ['list' => implode(', ', array_keys($view->sorts()))])], ['--size', t('How many at once')], ['--page', t('The next ones')]];
        foreach ($view->fields() as $name => $field) { $rows[] = ['--' . $dash($name), t((string) $field->title)]; }
        $ways = array_filter(Conditions::all(), static fn ($one) => ! in_array($one->takes, ['two', 'values', 'relation'], true));
        return ($view->facts['title'] ?? $command->word) . "\n" . $table($rows) . "\n\n" . t('A value alone means that it is so: {example}. Before it can stand another way of comparing: {list}.', ['example' => '--tags=roses', 'list' => implode(', ', array_map(static fn ($one) => $one->name, $ways))]) . ' ' . t('For example: {example}', ['example' => '--published="after 2026-01-01" --person=followed']) . "\n\n" . t('In another form, with “as” at the end: {list}.', ['list' => $forms(['export', 'feed'])]);
    }
    if ($means instanceof Idea) { return Command::told($means); }
    $action = Command::action($command);
    $name = $means->folder === 'Kinds' ? $means->name : $dash($action->name);
    $idea = Idea::get($command->ideas[0] ?? 0);
    $title = $action->called('Do') . ($action->on === 'kind' && isset($command->values['kind']) ? ': ' . Kinds::get($command->values['kind'])->called('One') : '');
    $rows = [];
    foreach (Action::fields($action, $idea ? [$idea] : [], $command->values) as $field) { if (! $field->computed) { $rows[] = ['--' . $dash($field->name), Field::explained($field)]; } }
    $example = $before . match (true) {
        $means->folder === 'Kinds' => "$name …",
        $action->on === 'kind' => "$name $one …",
        $action->on === 'nothing' => $name,
        default => "$name 17",
    };
    return $title . ($action->about ? '. ' . t((string) $action->about) : '') . "\n  $example" . ($rows ? "\n\n" . t('Questions') . "\n" . $table($rows) : '') . ($action->confirm ? "\n\n" . t('It asks whether you are sure; --yes answers that.') : '');
};
