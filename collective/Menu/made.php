<?php
namespace Collective;

/**
 * Makes the page that is open, without showing it, and returns it: only then does it know what else can be seen there, and what is related to it. Null if there
 * is nothing that can be made, or if it leads somewhere else.
 *
 *     Person::current(ada());
 *     array_keys(Menu::at('/search?words=tea')->made()->views)[0]  →  '/search?words=tea'
 *     [Menu::at('/')->made(), Menu::at('/do/export')->made()]  →  [null, null]
 *
 * Some pages look into the menus themselves, such as the examples, which say where a function stands. They are not made
 * again while they are made.
 *
 *     Person::current(olivia());
 *     Menu::at('/examples/newspaper')->made()->title  →  'Like a newspaper'
 */
return function (Menu $menu): ?Page {
    static $isMaking = false;
    $page = $menu->page;
    if ($isMaking || ! $page || $page->of || $page->word->isData || in_array($page->word->name, ['any', 'home', 'do', 'add', 'menu', 'related'], true)) { return null; }
    [$isAsking, $isMaking] = [Wizard::$isAsking, true];
    try { $page->word->show($page); } catch (Problem) { return null; } finally { [Wizard::$isAsking, $isMaking] = [$isAsking, false]; }
    return $page->goes === '' ? $page : null;
};
