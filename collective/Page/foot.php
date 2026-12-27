<?php
namespace Collective;

/**
 * Makes the foot of every page: the pages for which the owner has chosen this place, and whose network it is.
 *
 *     make('page', ['title' => 'Privacy', 'name' => 'privacy-policy', 'foot' => true], cora());
 *     str_contains(Page::foot(Page::find('/')), 'href="/privacy-policy"')  →  true
 */
return function (Page $page): Html {
    $pages = Find::kind('page', ['where' => [['foot', 'yes']], 'sort' => 'title'], Person::guest())->ideas(20);
    return Html::footer(['class' => 'foot'], Html::ul(array_map(static fn ($one) => Html::li(Html::a($one->title, ['href' => $one->url()])), $pages), Html::li('© ', Time::date(time(), 'Y'), ' ', (string) Setting::get('name'))));
};
