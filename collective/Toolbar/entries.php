<?php
namespace Collective;

/**
 * Returns what stands in a toolbar at the moment, as entries: each goes by the page that is open, and says how it is now. What is not possible there, or not for this
 * person, is not among them. A menu in it is opened only when somebody wants it.
 *
 *     $toolbar = make('toolbar', ['stands' => 'top', 'entries' => [['what' => 'page:search', 'title' => 'Find it'], ['what' => '-'], ['what' => 'deed:edit', 'keys' => 'Alt+Shift+E'], ['what' => 'menu:file/new'], ['what' => 'page:manage_look'], ['what' => 'page:nothing']]], ada());
 *     Person::current(ada());
 *     $titles = static fn (string $of) => array_map(static fn ($entry) => $entry['title'] ?? $entry, Toolbar::entries($toolbar, Menu::at($of)));
 *     [$titles('/'), $titles(make('post', [], ada())->url())]  →  [['Find it', '-', 'New'], ['Find it', '-', 'Edit', 'New']]
 *     array_column(Toolbar::entries($toolbar, Menu::at(make('post', [], ada())->url())), 'keys')  →  ['S', 'Alt+Shift+E']
 *
 * Toolbars can stand inside of each other, also in a circle.
 *
 *     [$one, $two] = [make('toolbar', ['title' => 'One', 'stands' => 'menu'], ada()), make('toolbar', ['title' => 'Two', 'stands' => 'inside'], ada())];
 *     $one->set(['entries' => [['what' => "idea:$two->id"], ['what' => 'page:search']]]); $two->set(['entries' => [['what' => "idea:$one->id"], ['what' => 'page:home']]]); $one->save(); $two->save();
 *     array_column(Toolbar::entries($one, Menu::at('/')), 'title')  →  ['Two', 'Search']
 */
return function (Idea $toolbar, Menu $menu): array {
    static $open = [];
    if (isset($open[$toolbar->id])) { return []; }
    $open[$toolbar->id] = true;
    try {
        $entries = [];
        foreach ((array) $toolbar->entries as $row) {
            $what = is_array($row) && is_string($row['what'] ?? null) ? $row['what'] : '';
            if ($what === '-') { $entries[] = '-'; continue; }
            $entry = $menu->entry($what, array_filter(['title' => $row['title'] ?? null, 'keys' => $row['keys'] ?? null], static fn ($own) => is_string($own) && $own !== ''));
            if (! $entry || isset($entry['branch']) && ! $menu->isThere($entry['branch'])) { continue; }
            $entries[] = isset($entry['branch']) ? ['isLater' => true] + $entry : $entry;
        }
        return $menu->tidy($entries);
    } finally { unset($open[$toolbar->id]); }
};
