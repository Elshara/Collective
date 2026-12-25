<?php
namespace Collective;

return ['title' => 'Menu', 'about' => 'Where people can go from every page', 'icon' => 'list', 'who' => ['administrator'], 'part' => 'manage', 'group' => 'The network', 'order' => 42, 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $page->trail = ['/manage' => t('Manage')];
    return Action::form(Actions::get('set_ways'));
}];
