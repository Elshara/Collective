<?php
namespace Collective;

/**
 * Everything about one toolbar: what stands in it, its name, where it stands, how it looks, for whom it is. Each value says how it is now, and is changed by itself.
 *
 *     Person::current(ada());
 *     $toolbar = make('toolbar', ['title' => 'Mine', 'stands' => 'top', 'entries' => [['what' => 'page:search']]], ada());
 *     $titles = array_column(array_filter(Menu::at('/')->holds("own/change/$toolbar->id"), 'is_array'), 'title');
 *     [array_slice($titles, 0, 4), in_array('Delete', $titles, true)]  →  [['Put a function into it', 'Where it stands', 'Name', 'What stands in it'], true]
 *     Person::current(ben());
 *     Menu::at('/')->holds("own/change/$toolbar->id")  →  []
 */
return function (Menu $menu, string $rest): array {
    $toolbar = Idea::get((int) $rest);
    if ($toolbar?->kind !== 'toolbar' || ! $menu->person->may('edit', $toolbar)) { return []; }
    $deed = static fn (string $name) => $menu->entry("deed:$name?about=$toolbar->id");
    // They are about this toolbar, and not about what is open
    $values = array_map(static fn ($one) => ['key' => "$one[key]&about=$toolbar->id"] + $one, array_values(Action::values(Actions::get('edit'), $toolbar)));
    return [$deed('put_in'), '-', ...$values, '-', $deed('put_away'), $deed('copy'), $deed('delete')];
};
