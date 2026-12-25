<?php
namespace Collective;

return ['title' => 'Buttons, automations, views', 'about' => 'What people here have built: pages, own buttons, automations, measures, views', 'icon' => 'blocks', 'who' => ['administrator'], 'part' => 'manage', 'group' => 'How it works', 'order' => 31, 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $page->trail = ['/manage' => t('Manage')];
    $kinds = array_filter(Kinds::all(), static fn ($kind) => $kind->group === 'building');
    uasort($kinds, static fn ($a, $b) => $a->order <=> $b->order);
    $name = strtr((string) ($page->rest[0] ?? 'page'), '-', '_');
    if (! isset($kinds[$name])) { throw new Problem(t('This page does not exist.'), '', 404); }
    foreach ($kinds as $one => $kind) { $page->tabs['/manage/built' . ($one === 'page' ? '' : "/$one")] = [t((string) $kind->plural), $kind->icon]; }
    $kind = $kinds[$name];
    $page->about = t((string) $kind->about);
    $page->buttons = [Html::a(['href' => "/do/publish?kind=$name", 'class' => 'button main-button'], Icon::show('plus'), t('New: {kind}', ['kind' => t((string) $kind->title)]))];
    return (new View(['kinds' => [$name], 'states' => ['public', 'draft', 'hidden', 'waiting'], 'sort' => 'title', 'display' => 'table', 'displays' => ['table', 'list'], 'bulk' => true, 'columns' => ['title', 'person', 'state', 'published', 'menu'], 'size' => 50, 'icon' => $kind->icon, 'empty' => 'There is nothing here yet.'], $page->query, '/manage/built' . ($name === 'page' ? '' : "/$name")))->show();
}];
