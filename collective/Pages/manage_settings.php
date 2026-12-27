<?php
namespace Collective;

return ['title' => 'Settings', 'about' => 'Name, language, who can join, safety, currencies', 'icon' => 'settings', 'who' => ['administrator'], 'part' => 'manage', 'level' => 'system', 'group' => 'The network', 'order' => 40, 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $page->trail = ['/manage' => t('The network')];
    $name = (string) ($page->rest[0] ?? 'network');
    $pages = Setting::pages();
    if (! isset($pages[$name])) { throw new Problem(t('This page does not exist.'), '', 404); }
    foreach ($pages as $one => $title) { $page->tabs['/manage/settings' . ($one === 'network' ? '' : "/$one")] = $title; }
    return Action::form(Actions::get('configure'), [], ['page' => $name, 'here' => $page->address()]);
}];
