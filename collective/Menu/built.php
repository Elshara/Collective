<?php
namespace Collective;

/**
 * Returns what somebody has built here and what stands in one place of the menus. Each thing is where it belongs by what it does: a page in "View, Go to", a list in
 * "View, Browse", a button that adds something in "File, New", one that does something with whatever is open in "Local, Actions". Whoever has built it can say
 * that it stands in another menu, or in none (see Field/inMenu.php); there, it has a group with the name of the network.
 *
 *     $rules = make('page', ['title' => 'Our rules', 'menu' => 'help'], olivia()); $forum = make('page', ['title' => 'Forum'], olivia()); make('page', ['title' => 'Hidden', 'menu' => 'none'], olivia());
 *     Person::current(ada());
 *     $of = static fn (string $branch, string $at = '/') => array_column(Menu::at($at)->built($branch), 'title');
 *     [$of('view/places'), $of('help'), $of('view'), $of('file')]  →  [['Forum'], ['Our rules'], [], []]
 *
 * A button on a page stands in the menu only if it does something that is not there already.
 *
 *     $button = static fn (array $values) => make('action', $values + ['place' => $forum->id], olivia());
 *     $button(['title' => 'The museum', 'does' => 'open', 'opens' => 'elsewhere', 'to' => 'https://example.org/']); $button(['title' => 'Write', 'does' => 'add', 'adds' => 'post']); $button(['title' => 'Say it', 'does' => 'add', 'adds' => 'post', 'menu' => 'people']);
 *     [$of('view/places'), $of('file/new'), $of('people')]  →  [['Forum', 'The museum'], [], ['Say it']]
 *
 * One can be made for the menu alone, and does there what it says with whatever is open.
 *
 *     make('action', ['title' => 'Keep this', 'kinds' => ['menu'], 'does' => 'act', 'deed' => 'save'], olivia()); $post = make('post', ['title' => 'Tea'], ben());
 *     [$of('local/act'), $of('local/act', $post->url())]  →  [[], ['Keep this']]
 */
return function (Menu $menu, string $branch): array {
    if ($menu->built === null) {
        $menu->built = $all = []; // a menu of one's own can lead back to this one
        $first = Home::first($menu->person);
        $in = static fn (string $usual, mixed $chosen): string => $chosen && $chosen !== strtok($usual, '/') ? (string) $chosen : $usual;
        foreach (Page::built($menu->person) as $one) { if ($one !== $first) { $all[$in($one->kind === 'view' ? 'view/lists' : 'view/places', $one->menu)][] = $menu->entry("idea:$one->id"); } }
        foreach (Idea::words('action') as $button) {
            $isMeant = in_array('menu', (array) ($button['kinds'] ?? []), true);
            if (! $isMeant && empty($button['place'])) { continue; }
            $usual = ['open' => $isMeant || in_array($button['opens'] ?? '', ['elsewhere', 'one'], true) ? 'view/places' : 'none', 'add' => $isMeant ? 'file/new' : 'none', 'act' => ! empty($button['with']) ? 'view' : ($isMeant ? 'local/act' : 'none')];
            $all[$in($usual[$button['does'] ?? ''] ?? 'none', $button['menu'] ?? '')][] = $menu->entry("idea:$button[idea]");
        }
        foreach ($menu->toolbars ??= Toolbar::all($menu->person) as $one) { if ($one->stands === 'inside' && $one->menu && $menu->isThere("own/menu/$one->id")) { $all[$one->menu][] = $menu->entry("idea:$one->id"); } }
        $menu->built = array_map(static fn ($some) => array_values(array_filter($some)), $all);
    }
    return $branch === 'none' ? [] : $menu->built[$branch] ?? [];
};
