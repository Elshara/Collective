<?php
namespace Collective;

return ['title' => 'Pages, buttons, views', 'about' => 'What people here have built: pages, own buttons, reactions, measures, views', 'menu' => 'settings', 'icon' => 'blocks', 'who' => ['administrator'], 'part' => 'manage', 'group' => 'How it works', 'order' => 31, 'view' => static function (Page $page): ?View {
    $name = strtr((string) ($page->rest[0] ?? 'page'), '-', '_');
    $kind = Kinds::find($name);
    return $kind?->group !== 'building' ? null : new View(['title' => $kind->called('Many'), 'kinds' => [$name], 'states' => ['public', 'draft', 'hidden', 'waiting'], 'sort' => 'title', 'display' => 'table', 'displays' => ['table', 'list'], 'bulk' => true, 'columns' => ['title', 'person', 'state', 'published', 'menu'], 'size' => 50, 'icon' => $kind->icon, 'empty' => 'There is nothing here yet.'], $page->query, '/manage/built' . ($name === 'page' ? '' : "/$name"));
}, 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $page->trail = ['/manage/overview' => t('The network')];
    $kinds = array_filter(Kinds::all(), static fn ($kind) => $kind->group === 'building' && ($kind->facts['on'] ?? true));
    uasort($kinds, static fn ($a, $b) => $a->order <=> $b->order);
    $name = strtr((string) ($page->rest[0] ?? 'page'), '-', '_');
    if (! isset($kinds[$name])) { throw new Problem(t('This page does not exist.'), '', 404); }
    foreach ($kinds as $one => $kind) { $page->views['/manage/built' . ($one === 'page' ? '' : "/$one")] = [$kind->called('Many'), $kind->icon]; }
    $kind = $kinds[$name];
    $page->about = t((string) $kind->about);
    $page->buttons = [Html::a(['href' => "/do/publish?kind=$name", 'class' => 'button main-button'], Icon::show('plus'), $kind->called('New'))];
    return $page->view()->show();
}];
