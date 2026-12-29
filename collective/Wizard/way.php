<?php
namespace Collective;

/**
 * Returns the entries that lead to the function of a wizard in the menus, from the title of the menu down to the function; [] if it stands in none. So a wizard can say
 * where it is, and lead back to there (see Menu/crumbs.php and leave.php).
 *
 *     Person::current(ada());
 *     $way = static fn (string $action, array $ideas, array $given) => array_column(Wizard::of(Actions::get($action), $ideas, $given)->way(), 'title');
 *     $way('publish', [], ['kind' => 'event', 'step' => 'time'])  →  ['File', 'New', 'Event']
 *     $post = make('post', ['title' => 'Tea'], ada());
 *     $way('move', [$post], [])  →  ['Local', 'Organise', 'Move']
 *     $way('shape_me', [], ['step' => 'tone', '_alone' => '1'])  →  ['View', 'Look', 'Light or dark']
 *
 * What has only been begun stands where it came from.
 *
 *     $way('edit', [make('event', ['title' => 'Picnic', 'state' => 'draft'], ada())], [])  →  ['File', 'New', 'Event']
 */
return function (Wizard $wizard): array {
    if (isset($wizard->look['way'])) { return $wizard->look['way']; }
    [$action, $given, $idea] = [$wizard->action, array_filter(array_diff_key($wizard->given, ['go' => 0, 'example' => 0]), 'is_scalar'), count($wizard->ideas) === 1 ? $wizard->ideas[0] : null];
    $draft = $action->name === 'edit' && $idea?->state === 'draft' ? $idea : null;
    if ($draft || $action->on === 'kind') {
        [$kind, $place] = $draft ? [$draft->kind, $draft->place] : [(string) ($given['kind'] ?? 'post'), (int) ($given['place'] ?? 0)];
        $menu = Menu::from($holder = $place ? Idea::get((int) $place) : null);
        $names = [...$holder ? ["insert:$kind", "add:$kind?place=$holder->id"] : [], "add:$kind"];
    } else {
        $menu = Menu::from($idea);
        $key = static fn (array $query): string => $menu->key(['address' => "/do/$action->name" . (($query += $idea ? ['about' => $idea->id] : []) ? '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '')]);
        $names = [...$wizard->at === '' || $wizard->at === '_start' ? [] : [$key(['step' => $wizard->at] + $given)], $key($given), $key([])];
    }
    return $wizard->look['way'] = $menu->path(array_values(array_unique(array_filter($names))));
};
