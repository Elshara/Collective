<?php
namespace Collective;

return ['title' => 'Ideas', 'inner' => true, 'keep' => 60, 'view' => static function (Page $page): ?View {
    $kind = Kinds::get($page->rest[0]);
    return isset($page->rest[1]) || $kind->group === 'inner' && $kind->name !== 'tag' ? null : new View(['kinds' => [$kind->name], 'title' => $kind->called('Section'), 'about' => t('{ideas} on {network}', ['ideas' => $kind->called('Section'), 'network' => (string) Setting::get('name')]), 'icon' => $kind->icon, 'where' => (array) $kind->lists, 'sort' => $kind->sort ?? 'newest', 'display' => $kind->display ?? 'cards', 'size' => 24], $page->query, "/$kind->address");
}, 'show' => static function (Page $page): ?Html {
    $kind = Kinds::get($page->rest[0]);
    $person = Person::current();
    if (isset($page->rest[1])) {
        if ($page->rest[1] !== 'new') { throw new Problem(t('This page does not exist.'), '', 404); }
        return $page->go("/do/publish?kind=$kind->name");
    }
    if ($kind->group === 'inner' && $kind->name !== 'tag' || $kind->group === 'building' && ! $person->id || ! $person->may('see', $kind->name) || in_array($kind->group, ['content', 'moment'], true) && ! isset(Kind::used()[$kind->name])) { throw new Problem(t('This page does not exist.'), '', 404); }
    $page->title = $kind->called('Section');
    $page->about = $kind->about ? t((string) $kind->about) : '';
    $view = $page->view();
    $page->description = $view->facts['about'];
    $page->feeds["/$kind->address/feed"] = $page->title;
    // Only the plain list belongs into search engines, not each way of sorting it
    $page->isIndexed = ! array_diff_key($page->query, ['page' => 0]);
    $page->address = $view->address(['page' => $view->page > 1 ? $view->page : null, 'words' => null, 'sort' => null, 'where' => null, 'display' => null, 'group' => null]);
    if ($person->may('publish', Idea::make($kind->name, [], $person))) { $page->buttons[] = Html::a(['href' => "/do/publish?kind=$kind->name", 'class' => 'button main-button', 'data-does' => 'ask'], Icon::show('plus'), $kind->called('New')); }
    if ($person->may('change_kind') && $kind->group !== 'inner') { $page->buttons[] = Html::a(['href' => "/do/change_kind?kind=$kind->name", 'class' => 'button plain round', 'aria-label' => t('Fields of {kind}', ['kind' => $kind->called('many')])], Icon::show('settings-2')); }
    if ($view->page === 1 && ! $view->chosen) { $page->beside = Suggest::around($kind); }
    return $view->show();
}];
