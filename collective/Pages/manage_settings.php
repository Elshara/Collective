<?php
namespace Collective;

return ['title' => 'Settings', 'about' => 'Name, language, who can join, safety, currencies', 'menu' => 'settings', 'icon' => 'settings', 'doors' => ['' => ['All values on one page', 'settings']], 'who' => ['administrator'], 'part' => 'manage', 'group' => 'The network', 'order' => 40, 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $page->trail = ['/manage/overview' => t('The network')];
    $name = (string) ($page->rest[0] ?? 'network');
    $pages = Setting::pages();
    if (! isset($pages[$name])) { throw new Problem(t('This page does not exist.'), '', 404); }
    foreach ($pages as $one => $title) { $page->views['/manage/settings' . ($one === 'network' ? '' : "/$one")] = $title; }
    return Action::form(Actions::get('configure'), [], ['page' => $name, 'here' => $page->address()]);
}];
