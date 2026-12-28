<?php
namespace Collective;

/**
 * Makes a format of one's own, or changes one that exists. What somebody has written before is begun with a new one at once.
 *
 *     $make = fn ($values, $who = null) => Action::run('shape', null, $values + ['_form' => '1', 'title' => 'Tasting', 'parts' => ['text', 'new_money', 'new_web'], 'display' => 'gallery', 'sort' => 'newest', 'like' => 'event', 'does' => ['talk'], 'who' => 'member', 'sees' => 'each'], $who ?? olivia());
 *     $outcome = $make(['words' => 'Wine from the south']);
 *     $kind = Kinds::get('tasting');
 *     [$kind->plural, $kind->display, $kind->address, $kind->is('event'), $kind->talk, $kind->reacts]  →  ['Tastings', 'gallery', 'tastings', true, true, false]
 *     array_values(array_intersect(['title', 'time', 'text', 'web'], array_keys(Field::asked('tasting'))))  →  ['title', 'time', 'text', 'web']
 *     array_keys(array_filter(Field::asked('tasting'), static fn ($field) => $field->isAsked))  →  ['text', 'price', 'web']
 *     $draft = Idea::get((int) substr(strstr($outcome->go, 'about='), 6));
 *     [$draft->kind, $draft->title, $draft->state]  →  ['tasting', 'Wine from the south', 'draft']
 *     $made = Idea::make('tasting', ['title' => 'Tea', 'time' => ['from' => time() + 9000]], ada()); $made->save();
 *     Action::fits(Actions::get('attend'), $made, ben())  →  true
 *     [$make([])->problems, $make(['title' => 'Other'], ben())->isGood()]  →  [['title' => 'This name is taken already.'], false]
 *
 * What visitors can begin before they have an account is chosen; by itself, they look.
 *
 *     $guest = Person::guest(); $begins = static fn () => Action::begins(Actions::get('publish'), 'tasting', $guest);
 *     [$begins(), Action::run('shape', null, ['kind' => 'tasting', 'guests' => ['publish', 'attend']], olivia())->isGood(), $begins(), Kinds::get('tasting')->guests]  →  [false, true, true, ['publish', 'attend']]
 *
 * The same sentences change it afterwards, one value at a time, and everything that came with the program, profiles as well.
 *
 *     $change = static fn ($values) => Action::run('shape', null, $values + ['kind' => 'tasting'], olivia())->isGood();
 *     $change(['parts' => ['text', 'new_lines'], 'display' => 'table', 'does' => ['reacts'], 'who' => 'moderator'])  →  true
 *     [Kinds::get('tasting')->display, Kinds::get('tasting')->talk, Kinds::get('tasting')->who['publish'], isset(Field::asked('tasting')['web']), array_filter(Field::asked('tasting'), static fn ($field) => $field->type()->name === 'lines') !== []]  →  ['table', false, ['moderator'], false, true]
 *     [$change(['title' => 'Wine tasting']), Kinds::get('tasting')->title, Kinds::get('tasting')->plural, Kinds::get('tasting')->display]  →  [true, 'Wine tasting', 'Wine tastings', 'table']
 *     [$change(['plural' => 'Evenings with wine', 'address' => 'evenings']), $change(['title' => 'Evening']), Kinds::get('tasting')->plural, Kinds::get('tasting')->address]  →  [true, true, 'Evenings with wine', 'evenings']
 *     Action::run('shape', null, ['_form' => '1', 'kind' => 'person', 'parts' => ['avatar', 'text', 'city'], 'display' => 'cards', 'sort' => 'newest'], olivia())->isGood()  →  true
 *     [isset(Field::asked('person')['city']), isset(Field::asked('person')['birthday']), Kinds::get('person')->display]  →  [true, false, 'cards']
 *     [$change(['kind' => 'person', 'parts' => ['text', 'city', 'web']]), $change(['kind' => 'person', 'sort' => 'newest'])]  →  [true, true]
 *     array_keys(array_filter(Field::asked('person'), static fn ($field) => $field->isAsked))  →  ['text', 'city', 'web']
 *     [$change(['kind' => 'comment', 'title' => 'Answer']), Kinds::get('comment')->plural]  →  [true, 'Answers']
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): Idea {
    $kind = Kinds::find(is_string($values['kind'] ?? null) ? $values['kind'] : '');
    $title = trim((string) ($values['title'] ?? ''));
    $isNew = ! $kind;
    if ($isNew) {
        $name = strtr(Text::slug($title), '-', '_');
        if ($name === '' || ctype_digit($name[0])) { $name = 'own_' . ($name ?: bin2hex(random_bytes(3))); }
        if (Kinds::exists($name) && ! isset(Kind::library()[$name])) { throw new Problem(t('This name is taken already.'), 'title'); }
        // Its name lies on the shelf already: then it gets that one, with what is wanted here
        if (Kinds::exists($name)) { $name = 'own_' . $name; }
        $idea = Idea::make('kind', ['name' => $name], $person);
        $idea->like = (string) $values['like'];
        $idea->icon = (string) (Kinds::get($idea->like)->icon ?? 'box');
        $address = Text::slug(Kind::plural($title));
        $there = Page::find("/$address");
        $idea->address = $there && $there->word->name !== 'any' && ! in_array($there->rest[0] ?? '', array_keys(Kind::library()), true) ? $address . '-' . bin2hex(random_bytes(2)) : $address;
        // It holds what has been chosen, and nothing else; each of these is a question to whoever adds one. What it is like brings along what
        // it needs. They are asked in the order in which they stand in the list, and what every idea has comes last
        $at = static fn (string $part): int => 10 + (int) array_search($part, (array) $values['parts'], true);
        $usual = array_flip(['tags', 'audience', 'place', 'language']);
        [$rows, $done, $has] = [[], [], Kind::base('', $idea->like)];
        foreach ($has as $id => $field) {
            $part = $id === 'text' ? 'text' : 'new_' . $field->type()->name;
            $row = ['name' => $id, 'base' => true, 'order' => isset($usual[$id]) ? 99 : ($field->required || $id === 'title' ? 1 : 98)];
            if ($id === 'title' && $idea->like === 'post') { $row = ['title' => t('Name'), 'ask' => t('What is it called?'), 'required' => true, 'group' => ''] + $row; }
            elseif (! isset($usual[$id]) && $id !== 'title' && ! $field->required && ! $field->when) {
                $isChosen = in_array($part, (array) $values['parts'], true) && ! isset($done[$part]);
                if ($isChosen) { $done[$part] = true; $row = ['order' => $at($part), 'group' => '', 'isAsked' => true] + ($id === 'text' && $idea->like === 'post' ? ['title' => t('Text'), 'ask' => t('What do you want to say about it?')] : []) + $row; }
                elseif ($id === 'text' || $idea->like === 'post') { $row['off'] = true; }
            }
            $rows[] = $row;
        }
    } else {
        $has = [];
        [$known] = Kind::parts($kind);
        $rows = Kind::asIdea($kind->name)['fields'];
        // What is wanted from now on is asked. The first time, that is everything that people say about themselves
        $isFirst = $kind->name === 'person' && ! Idea::called('kind', 'person');
        if (in_array('parts', $outcome->said, true)) {
            $rows = array_values(array_filter(array_map(static function ($row) use ($known, $values, $isFirst) {
                if (! isset($known[$row['name']])) { return $row; } // not asked here: it stays as it is
                if (in_array($row['name'], (array) ($values['parts'] ?? []), true)) { return ($isFirst || ! empty($row['off']) ? ['isAsked' => true] : []) + array_diff_key($row, ['off' => 0]); }
                return empty($row['base']) ? null : ['off' => true] + $row;
            }, $rows)));
        }
        $idea = Kind::own($kind, $person);
    }
    // What is to be added, with the question that comes ready with it
    foreach ((array) ($values['parts'] ?? []) as $part) {
        $type = str_starts_with((string) $part, 'new_') ? substr($part, 4) : '';
        if (! Fields::exists($type) || isset($done[$part]) || isset($has[(string) (Fields::get($type)->facts['usual'] ?? '')])) { continue; }
        $row = Field::begun($type, '', [...array_column($rows, 'name'), ...array_keys($has)]);
        $rows = $isNew ? [...$rows, $row + ['order' => $at($part)]] : Field::placed($rows, $row['name'] ?? '', $row);
    }
    if ($isNew) { usort($rows, static fn ($a, $b) => $a['order'] <=> $b['order']); }
    Kind::asks($idea, $isNew ? array_map(static fn ($row) => array_diff_key($row, ['order' => 0]), $rows) : $rows);
    foreach (['display', 'sort'] as $name) { if (isset($values[$name])) { $idea->$name = (string) $values[$name]; } }
    if (isset($values['title'])) {
        if ($isNew || t((string) $kind->title) !== $title) {
            // Several of them are called as they follow from one, unless somebody has said it differently
            if ($isNew || (string) $kind->plural === Kind::plural((string) $kind->title) || $idea->plural === Kind::plural($idea->title)) { $idea->plural = Kind::plural($title); }
            $idea->title = $title;
        }
    }
    if (isset($values['who'])) {
        $idea->text = (string) ($values['text'] ?? '');
        $does = (array) ($values['does'] ?? []);
        $idea->talk = in_array('talk', $does, true);
        $idea->reacts = in_array('reacts', $does, true);
        [$idea->sharing, $idea->saving] = [in_array('sharing', $does, true), in_array('saving', $does, true)];
        $idea->who = ['publish' => [(string) $values['who']]] + (array) ($kind->who ?? []);
    }
    if (isset($values['sees'])) { $idea->sees = (string) $values['sees']; }
    if (isset($values['guests'])) { $idea->guests = array_values((array) $values['guests']); }
    // What is rare is kept only if it is different now
    foreach ($isNew ? [] : ['plural', 'icon', 'address', 'schema'] as $name) {
        $is = $name === 'plural' ? t((string) $kind->plural) : (string) $kind->$name;
        if (array_key_exists($name, $values) && (string) $values[$name] !== $is) { $idea->$name = (string) $values[$name]; }
    }
    $idea->save();
    Words::forget();
    if (! $isNew) { $outcome->go = "/do/shape?kind=$kind->name"; $outcome->message = t('Kept.'); return $idea; }
    $draft = Talk::begin(Kinds::get($idea->name), trim((string) ($values['words'] ?? '')), null, null, array_filter(explode(',', (string) ($values['sent'] ?? ''))));
    $outcome->message = t('“{name}” is there. You are making the first one.', ['name' => $title]);
    $outcome->go = "/do/edit?about=$draft->id";
    return $idea;
};
