<?php
namespace Collective;

return ['title' => 'Menu', 'about' => 'Where people can go from every page', 'icon' => 'list', 'who' => ['administrator'], 'part' => 'manage', 'level' => 'views', 'group' => 'The network', 'order' => 42, 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $page->trail = ['/manage' => t('The network')];
    return Action::form(Actions::get('set_ways'));
}];
