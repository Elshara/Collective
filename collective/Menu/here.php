<?php
namespace Collective;

/**
 * Returns the page on which somebody has opened the menu, with everything that it knows about itself: what it is about, what else
 * can be seen there, and what belongs to it. A page that they may not see is none, and neither is a question.
 *
 *     Person::current(ada());
 *     Menu::here(new Page(Pages::get('view'), '/view', [], ['of' => '/@ada']))->idea->name  →  'ada'
 *     [Menu::here(new Page(Pages::get('view'), '/view', [], ['of' => '/manage/people'])), Menu::here(new Page(Pages::get('view'), '/view'))]  →  [null, null]
 */
return function (Page $page): ?Page {
    $of = Menu::of($page);
    if ($of === '') { return null; }
    parse_str((string) parse_url($of, PHP_URL_QUERY), $query);
    $path = rawurldecode((string) parse_url($of, PHP_URL_PATH));
    $here = Page::find($path, $query + View::usual($path));
    if (! $here || $here->of || $here->word->isData || in_array($here->word->name, ['any', 'home', 'do', 'add', 'view', 'manage'], true)) { return null; }
    $isAsking = Wizard::$isAsking;
    try {
        $here->allow();
        $here->word->show($here);
    } catch (Problem) { return null; } finally { Wizard::$isAsking = $isAsking; }
    return $here->goes === '' ? $here : null;
};
