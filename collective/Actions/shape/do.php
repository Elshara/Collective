<?php
namespace Collective;

/**
 * Makes a format of one's own, or changes one that exists. What somebody has written before is begun with a new one at once.
 *
 *     $make = fn ($values, $who = null) => Action::run('shape', null, $values + ['_form' => '1', 'title' => 'Tasting', 'parts' => ['text', 'new_money', 'new_web'], 'display' => 'gallery', 'sort' => 'newest', 'like' => 'event', 'does' => ['talk'], 'who' => 'member'], $who ?? olivia());
 *     $outcome = $make(['words' => 'Wine from the south']);
 *     $kind = Kinds::get('tasting');
 *     [$kind->plural, $kind->display, $kind->address, $kind->is('event'), $kind->talk, $kind->reacts]  →  ['Tastings', 'gallery', 'tastings', true, true, false]
 *     array_values(array_intersect(['title', 'time', 'text', 'web'], array_keys(Field::asked('tasting'))))  →  ['title', 'time', 'text', 'web']
 *     array_keys(array_filter(Field::asked('tasting'), static fn ($field) => $field->isAsked))  →  ['text', 'price', 'web']
 *     $draft = Idea::get((int) substr(strstr($outcome->go, 'draft='), 6));
 *     [$draft->kind, $draft->title, $draft->state]  →  ['tasting', 'Wine from the south', 'draft']
 *     $made = Idea::make('tasting', ['title' => 'Tea', 'time' => ['from' => time() + 9000]], ada()); $made->save();
 *     Action::fits(Actions::get('attend'), $made, ben())  →  true
 *     [$make([])->problems, $make(['title' => 'Other'], ben())->isGood()]  →  [['title' => 'This name is taken already.'], false]
 *
 * The same sentences change it afterwards, and everything that came with the program, profiles as well.
 *
 *     $make(['kind' => 'tasting', 'title' => 'Tasting', 'parts' => ['text', 'new_lines'], 'display' => 'table', 'does' => ['reacts'], 'who' => 'moderator'])->isGood()  →  true
 *     [Kinds::get('tasting')->display, Kinds::get('tasting')->talk, Kinds::get('tasting')->who['publish'], isset(Field::asked('tasting')['web']), isset(Field::asked('tasting')['lines'])]  →  ['table', false, ['moderator'], false, true]
 *     Action::run('shape', null, ['_form' => '1', 'kind' => 'person', 'parts' => ['avatar', 'text', 'city'], 'display' => 'cards', 'sort' => 'newest'], olivia())->isGood()  →  true
 *     [isset(Field::asked('person')['city']), isset(Field::asked('person')['birthday']), Kinds::get('person')->display]  →  [true, false, 'cards']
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
        // It holds what has been chosen, and nothing else; each of these is a question to whoever adds one
        $rows = $idea->like === 'post' ? [['name' => 'title', 'title' => t('Name'), 'ask' => t('What is it called?'), 'required' => true, 'type' => 'line', 'group' => '', 'order' => 1]] : [];
        $has = Field::all($idea->like);
        $done = [];
        // They are asked in the order in which they stand in the list
        $at = static fn (string $part): int => 10 + (int) array_search($part, (array) $values['parts'], true);
        foreach (array_diff_key($has, ['title' => 0, 'tags' => 0, 'audience' => 0, 'place' => 0, 'language' => 0]) as $id => $field) {
            if ($field->computed || $field->inner || $field->auto || $field->required || $field->when) { continue; }
            $part = $id === 'text' ? 'text' : 'new_' . $field->type()->name;
            if (in_array($part, (array) $values['parts'], true)) { if (! isset($done[$part])) { $rows[] = ['name' => $id, 'group' => '', 'isAsked' => true, 'order' => $at($part)] + ($id === 'text' && $idea->like === 'post' ? ['title' => t('Text'), 'ask' => t('What do you want to say about it?')] : []); } $done[$part] = true; }
            elseif ($id === 'text' || $idea->like === 'post') { $rows[] = ['name' => $id, 'off' => true]; }
        }
    } else {
        $idea = Idea::get((int) ($kind->facts['idea'] ?? 0)) ?? Idea::called('kind', $kind->name) ?? Idea::make('kind', ['name' => $kind->name], $person);
        $has = [];
        [$known] = Kind::parts($kind);
        $rows = array_values(array_filter(array_map(static function ($row) use ($known, $values) {
            if (! isset($known[$row['name']])) { return $row; } // not asked here: it stays as it is
            if (in_array($row['name'], (array) ($values['parts'] ?? []), true)) { return array_diff_key($row, ['off' => 0]); }
            return empty($row['base']) ? null : ['off' => true] + $row;
        }, Kind::asIdea($kind->name)['fields'])));
    }
    // What is to be added
    $types = ['picture' => ['picture', 'Picture', 'Which picture belongs to it?'], 'files' => ['files', 'Pictures and files', 'Which pictures and files belong to it?'], 'span' => ['time', 'When?', 'When is it?'], 'spot' => ['spot', 'Where?', 'Where is it?'], 'web' => ['web', 'Link', 'Which link belongs to it?'],
        'money' => ['price', 'Price', 'What does it cost?'], 'number' => ['number', 'Number', 'Which number belongs to it?'], 'lines' => ['lines', 'List', 'What is on the list?'], 'person' => ['whom', 'Who?', 'Who is it about?'], 'yes' => ['yes', 'Yes or no', 'Yes or no?']];
    foreach ((array) ($values['parts'] ?? []) as $part) {
        $type = str_starts_with((string) $part, 'new_') ? substr($part, 4) : '';
        if (isset($types[$type]) && ! isset($done[$part]) && ! isset($has[$types[$type][0]])) { $rows[] = ['name' => $types[$type][0], 'type' => $type, 'title' => t($types[$type][1]), 'ask' => t($types[$type][2]), 'isAsked' => true] + ($isNew ? ['order' => $at($part)] : []) + ($type === 'files' ? ['many' => true] : []); }
    }
    if ($isNew) { usort($rows, static fn ($a, $b) => ($a['order'] ?? 99) <=> ($b['order'] ?? 99)); }
    [$read] = Form::read(['fields' => Field::asked('kind')['fields']], ['fields' => $rows], ['fields' => $rows]);
    $idea->fields = $isNew ? $rows : $read['fields'];
    $idea->display = (string) $values['display'];
    $idea->sort = (string) $values['sort'];
    if (isset($values['title'])) {
        if ($isNew || t((string) $kind->title) !== $title) { $idea->title = $title; $idea->plural = Kind::plural($title); }
        $idea->text = (string) ($values['text'] ?? '');
        $does = (array) ($values['does'] ?? []);
        $idea->talk = in_array('talk', $does, true);
        $idea->reacts = in_array('reacts', $does, true);
        $idea->who = ['publish' => [(string) $values['who']]] + (array) ($kind->who ?? []);
    }
    if ($idea->title === '') { $idea->title = (string) $kind->title; $idea->plural = (string) $kind->plural; }
    $idea->state = 'public';
    $idea->save();
    Words::forget();
    if (! $isNew) { $outcome->go = '/' . Kinds::get($kind->name)->address; $outcome->message = t('Kept.'); return $idea; }
    $draft = Talk::begin(Kinds::get($idea->name), trim((string) ($values['words'] ?? '')), null, null, array_filter(explode(',', (string) ($values['sent'] ?? ''))));
    $outcome->message = t('“{name}” is there. You are making the first one.', ['name' => $title]);
    $outcome->go = "/say?draft=$draft->id";
    return $idea;
};
