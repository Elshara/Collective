<?php
namespace Collective;

/**
 * Describes a kind that comes with the program as if somebody had made it, so that an administrator can change it with the
 * same form: its words, and all its fields, also those that have been left out. They stay where the owner has put them.
 *
 *     $photo = Kind::asIdea('photo');
 *     [$photo['title'], $photo['fields'][0]]  →  ['Photo', ['name' => 'image', 'base' => true, 'type' => 'picture', 'title' => 'Photo', 'ask' => 'Which photo is it?', 'required' => true, 'isNeeded' => true]]
 *     Idea::make('kind', ['name' => 'photo', 'title' => 'Picture', 'plural' => 'Pictures', 'fields' => [['name' => 'spot', 'base' => true, 'title' => 'Seen at', 'off' => true], ['name' => 'camera', 'title' => 'Camera']]], olivia())->save();
 *     $fields = array_column(Kind::asIdea('photo')['fields'], null, 'name');
 *     [$fields['spot']['title'], $fields['spot']['off'], $fields['camera']['title'], isset(Field::asked('photo')['spot'])]  →  ['Seen at', true, 'Camera', false]
 *     array_slice(array_keys($fields), 0, 3)  →  ['spot', 'camera', 'image']
 *
 * What comes with the format that an own one is like is the same as what comes with the program. With another name, the question that came
 * with the old one is gone, unless somebody has asked it differently.
 *
 *     Idea::make('kind', ['title' => 'Tasting', 'plural' => 'Tastings', 'like' => 'event'], olivia())->save();
 *     array_column(Kind::asIdea('tasting')['fields'], 'isNeeded', 'name')  →  ['title' => true, 'time' => true]
 *     [$fields['spot']['ask'] ?? '', array_column(Kind::asIdea('event')['fields'], 'ask', 'name')['spot']]  →  ['', 'Where does it take place?']
 *
 * What an owner has emptied stays empty, however often something else is changed.
 *
 *     $change = static fn () => Kind::asks(Kind::own(Kinds::get('poll'), olivia()), Kind::asIdea('poll')['fields'])->save();
 *     Idea::make('kind', ['name' => 'poll', 'title' => 'Poll', 'plural' => 'Polls', 'fields' => [['name' => 'tags', 'base' => true, 'help' => '']]], olivia())->save(); $change(); $change();
 *     [Field::asked('poll')['tags']->help, Field::asked('poll')['tags']->title]  →  ['', 'Tags']
 */
return function (string $name): array {
    $kind = Kinds::find($name) ?? throw new Problem(t('There is no such kind of content.'), '', 404);
    $own = array_column((array) Idea::get((int) ($kind->facts['idea'] ?? 0))?->fields, null, 'name');
    $base = Kind::base($name, (string) ($kind->facts['like'] ?? ''));
    $fields = Field::asked($name) + $base;
    if (array_intersect_key($own, $base)) { $fields = array_replace(array_intersect_key($own, $fields), $fields); }
    $rows = [];
    foreach ($fields as $id => $field) {
        $of = $base[$id] ?? null;
        if (! $of) { $rows[] = ['name' => $id] + array_diff_key($field->facts, ['order' => 0]); continue; }
        $usual = ['title' => t((string) $of->title), 'ask' => t((string) $of->ask), 'help' => t((string) $of->help), 'group' => (string) $of->group, 'required' => (bool) $of->required, 'isAsked' => (bool) $of->isAsked, 'off' => false];
        $is = array_intersect_key($own[$id] ?? [], $usual);
        if (isset($is['title'])) { $usual['ask'] = ''; }
        // What somebody has emptied is said as well, or it would come back with the next change
        $rows[] = ['name' => $id, 'base' => true, 'type' => $of->type()->name] + array_filter(array_replace($usual, $is) + ['isNeeded' => (bool) $of->required], static fn ($value, $fact) => $value || isset($is[$fact]) && $usual[$fact], ARRAY_FILTER_USE_BOTH);
    }
    return ['title' => (string) $kind->title, 'plural' => (string) $kind->plural, 'text' => (string) $kind->about, 'icon' => (string) $kind->icon, 'address' => (string) $kind->address, 'fields' => $rows, 'display' => (string) $kind->display, 'sort' => (string) $kind->sort, 'talk' => (bool) $kind->talk, 'reacts' => (bool) $kind->reacts, 'sharing' => $kind->sharing !== false, 'saving' => $kind->saving !== false, 'sees' => (string) $kind->sees, 'guests' => (array) $kind->guests, 'like' => (string) $kind->like, 'schema' => (string) $kind->schema];
};
