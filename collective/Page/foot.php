<?php
namespace Collective;

/**
 * Makes the foot of every page, with the pages that every network needs.
 *
 *     make('page', ['title' => 'Privacy', 'name' => 'privacy-policy', 'foot' => true], cora());
 *     str_contains(Page::foot(Page::find('/')), 'href="/privacy-policy"')  →  true
 */
return function (Page $page): Html {
    $pages = Find::kind('page', ['where' => [['foot', 'yes']], 'sort' => 'title'], Person::guest())->things(20);
    return Html::footer(['class' => 'foot'], Html::ul(array_map(static fn ($one) => Html::li(Html::a($one->title, ['href' => $one->url()])), $pages),
        Html::li(Html::a(t('Overview'), ['href' => '/sitemap'])), Html::li(Html::a(t('Feeds and connections'), ['href' => '/connect'])), Html::li('© ', Time::date(time(), 'Y'), ' ', (string) Setting::get('name'))));
};
