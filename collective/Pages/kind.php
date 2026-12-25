<?php
namespace Collective;

return ['title' => 'Things', 'inner' => true, 'keep' => 60, 'show' => static function (Page $page): ?Html {
    $kind = Kinds::get($page->rest[0]);
    $person = Person::current();
    if (isset($page->rest[1])) {
        if ($page->rest[1] !== 'new') { throw new Problem(t('This page does not exist.'), '', 404); }
        return $page->go("/do/publish?kind=$kind->name");
    }
    if ($kind->group === 'inner' && $kind->name !== 'tag' || $kind->group === 'building' && ! $person->id || ! $person->may('see', $kind->name) || in_array($kind->group, ['content', 'moment'], true) && ! isset(Kind::used()[$kind->name])) { throw new Problem(t('This page does not exist.'), '', 404); }
    $page->title = t((string) $kind->plural);
    $page->about = $kind->about ? t((string) $kind->about) : '';
    $page->description = t('{things} on {network}', ['things' => $page->title, 'network' => (string) Setting::get('name')]);
    $page->feeds["/$kind->address/feed"] = $page->title;
    $view = new View(['kinds' => [$kind->name], 'title' => $page->title, 'icon' => $kind->icon, 'sort' => $kind->sort ?? 'newest', 'display' => $kind->display ?? 'cards', 'size' => 24], $page->query, "/$kind->address");
    // Only the plain list belongs into search engines, not each way of sorting it
    $page->isIndexed = ! array_diff_key($page->query, ['page' => 0]);
    $page->address = $view->address(['page' => $view->page > 1 ? $view->page : null, 'words' => null, 'sort' => null, 'where' => null, 'display' => null, 'group' => null]);
    if ($person->may('publish', Thing::make($kind->name, [], $person))) { $page->buttons[] = Html::a(['href' => "/do/publish?kind=$kind->name", 'class' => 'button main-button', 'data-does' => 'ask'], Icon::show('plus'), t('New')); }
    if ($view->page === 1 && ! $view->chosen) { $page->beside = Suggest::around($kind); }
    return $view->show();
}];
