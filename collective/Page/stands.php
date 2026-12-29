<?php
namespace Collective;

/**
 * Returns where in the menus the function stands that a page shows (see Menu/path.php): the page says it if it is about something, otherwise it stands there itself.
 *
 *     Person::current(ada());
 *     $page = Page::find('/settings/keys');
 *     array_column(Page::stands($page), 'title')  →  ['Settings', 'My account', 'Keys for programs']
 *     $page->way = Menu::at('/')->path('add:event');
 *     array_column(Page::stands($page), 'title')  →  ['File', 'New', 'Event']
 *     Page::stands(Page::find('/photos'))  →  []
 */
return fn (Page $page): array => $page->way ?: ($page->word->menu ? Menu::here($page)->path("page:{$page->word->name}") : []);
