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
 */
return function (string $name): array {
    $kind = Kinds::find($name) ?? throw new Problem(t('There is no such kind of content.'), '', 404);
    $own = array_column((array) Idea::get((int) ($kind->facts['idea'] ?? 0))?->fields, null, 'name');
    $base = Kind::base($name);
    $fields = Field::asked($name) + $base;
    if (array_intersect_key($own, $base)) { $fields = array_replace(array_intersect_key($own, $fields), $fields); }
    $rows = [];
    foreach ($fields as $id => $field) {
        $of = $base[$id] ?? null;
        if (! $of) { $rows[] = ['name' => $id] + array_diff_key($field->facts, ['order' => 0]); continue; }
        $usual = ['title' => t((string) $of->title), 'ask' => t((string) $of->ask), 'help' => t((string) $of->help), 'group' => (string) $of->group, 'required' => (bool) $of->required, 'isAsked' => (bool) $of->isAsked, 'off' => false];
        $rows[] = ['name' => $id, 'base' => true, 'type' => $of->type()->name] + array_filter(array_replace($usual, array_intersect_key($own[$id] ?? [], $usual)) + ['isNeeded' => (bool) $of->required]);
    }
    return ['title' => (string) $kind->title, 'plural' => (string) $kind->plural, 'text' => (string) $kind->about, 'icon' => (string) $kind->icon, 'address' => (string) $kind->address, 'fields' => $rows, 'display' => (string) $kind->display, 'sort' => (string) $kind->sort, 'talk' => (bool) $kind->talk, 'reacts' => (bool) $kind->reacts, 'like' => (string) $kind->like, 'schema' => (string) $kind->schema];
};
