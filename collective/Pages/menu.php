<?php
namespace Collective;

/**
 * Everything that can be done, on one page: the menus with all that is in them, and a field that finds a function by its words. /menu/file is one menu, /menu/file/new
 * one inside of it, and /menu/local?about=25 everything about one idea. The bar at the top fetches from here what it pulls down.
 */
return ['title' => 'Menu', 'about' => 'Everything that can be done here, and a field that finds it', 'icon' => 'menu', 'pops' => true, 'opens' => static fn (): bool => Menu::at()->titles() || Menu::at()->isLocal(), 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $text = static fn (string $name) => is_string($page->query[$name] ?? null) ? $page->query[$name] : '';
    $menu = Menu::here($page);
    // The menu of one idea that stands in a list, or on a page
    if ($text('about') !== '') {
        $idea = Idea::get((int) $text('about'));
        if (! $menu->isLocal()) { throw new Problem(t('Please sign in first.'), '', 401); }
        if (! $idea || ! $menu->person->sees($idea)) { throw new Problem(t('It does not exist any more.'), '', 404); }
    }
    [$menu->in, $menu->what] = [(int) $text('in'), $text('what')];
    $branch = implode('/', $page->rest);
    if (($page->rest[0] ?? '') === 'local' && ! $menu->isLocal()) { throw new Problem(t('Please sign in first.'), '', 401); }
    $title = $branch === '' ? '' : $menu->called($branch);
    if ($branch !== '' && $title === '') { throw new Problem(t('This page does not exist.'), '', 404); }
    // For the bar: what is pulled down from it, all at once; and what is fetched when somebody opens it
    $pull = static fn (string $branch, string $title): Html => $menu->pull($menu->holds($branch), $title, $branch === 'local' ? $menu->subject() : '');
    if ($text('as') === 'bar') { return Html::join(array_map(static fn ($way) => Html::div(['data-menu' => $way['branch'] ?? $menu->key($way)], isset($way['branch']) ? $pull($way['branch'], $menu->called($way['branch'])) : $menu->pull($way['holds'], $way['title'])), array_filter($menu->ways(), static fn ($way) => isset($way['branch']) || isset($way['holds'])))); }
    if ($text('as') === 'pull') { return $branch === '' ? $menu->pull($menu->all(), t('Menu')) : $pull($branch, $title); }
    $page->title = $title !== '' ? $title : t('What are you looking for?');
    if ($branch !== '') { [$page->about, $page->way] = [$menu->door($branch)[2] ?? '', $menu->path("menu:$branch")]; }
    $head = Page::top($page);
    if ($branch !== '') {
        $entries = $menu->holds($branch);
        return Html::join([$head, $entries ? $menu->tree($entries, $page->frame !== 'bare') : Html::p(t('There is nothing here at the moment.'), ['class' => 'muted'])]);
    }
    $words = trim($text('words'));
    $found = $words === '' ? [] : $menu->find($words);
    return Html::join([$head,
        Html::form(['method' => 'get', 'action' => '/menu', 'class' => 'find', 'role' => 'search', 'data-does' => 'find', 'aria-label' => t('Find a function')],
            $menu->of === '' ? null : Html::input(['type' => 'hidden', 'name' => 'of', 'value' => $menu->of]),
            Html::label(t('Find a function'), ['for' => 'find-words']), Html::div(['class' => 'field'], Html::input(['type' => 'search', 'id' => 'find-words', 'name' => 'words', 'value' => $words, 'autocomplete' => 'off', 'placeholder' => t('For example: {words}', ['words' => t('colour')])]), Html::button(['class' => 'only-without'], t('Find')))),
        Html::p($words === '' ? '' : ($found ? Text::count(count($found), 'One function', '{n} functions') : t('Nothing here is called like that. Other words may find it.')), ['role' => 'status', 'class' => 'muted', 'data-said' => true]),
        // With each function stands the way that leads to it
        Html::div(['class' => 'found', 'data-found' => true], $found ? $menu->tree(array_map(static fn ($one) => ['told' => implode(' › ', $one['way'])] + $one, $found)) : null),
        $words === '' ? Html::div(['class' => 'all-menus'], $menu->tree($menu->all())) : null]);
}];
