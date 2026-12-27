<?php
namespace Collective;

return ['title' => 'Look', 'also' => ['colour', 'design', 'theme', 'style', 'letters', 'font'], 'about' => 'Colours, letters, corners, own rules', 'icon' => 'palette', 'who' => ['administrator'], 'part' => 'manage', 'group' => 'The network', 'order' => 41, 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $page->trail = ['/manage' => t('Manage')];
    return Html::div(['data-does' => 'preview'], Action::form(Actions::get('set_look')));
}];
