<?php
namespace Collective;

/**
 * Makes the page that is open, without showing it, and returns it: only then does it know what else can be seen there, and what is related to it. Null if there
 * is nothing that can be made, or if it leads somewhere else.
 *
 *     Person::current(ada());
 *     array_keys(Menu::at('/search?words=tea')->made()->views)[0]  →  '/search?words=tea'
 *     [Menu::at('/')->made(), Menu::at('/do/export')->made()]  →  [null, null]
 */
return function (Menu $menu): ?Page {
    $page = $menu->page;
    if (! $page || $page->of || $page->word->isData || in_array($page->word->name, ['any', 'home', 'do', 'add', 'menu', 'related'], true)) { return null; }
    $isAsking = Wizard::$isAsking;
    try { $page->word->show($page); } catch (Problem) { return null; } finally { Wizard::$isAsking = $isAsking; }
    return $page->goes === '' ? $page : null;
};
