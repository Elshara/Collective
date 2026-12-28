<?php
namespace Collective;

/**
 * Makes the foot of every page: links to the pages for which the owner has chosen this place. Without one, there is no foot.
 *
 *     Page::foot()->isEmpty()  →  true
 *     make('page', ['title' => 'Privacy', 'name' => 'privacy-policy', 'foot' => true], cora());
 *     str_contains(Page::foot(), 'href="/privacy-policy"')  →  true
 */
return function (): Html {
    $pages = Find::kind('page', ['where' => [['foot', 'yes']], 'sort' => 'title'], Person::guest())->ideas(20);
    return $pages ? Html::footer(['class' => 'foot'], Html::ul(array_map(static fn ($one) => Html::li(Html::a($one->title, ['href' => $one->url()])), array_values($pages)))) : Html::raw('');
};
