<?php
namespace Collective;

return ['title' => 'Look', 'doors' => ['' => ['Colours, letters, corners', 'palette']], 'also' => ['colour', 'design', 'theme', 'style', 'letters', 'font'], 'about' => 'Colours, letters, corners, own rules', 'icon' => 'palette', 'who' => ['administrator'], 'part' => 'manage', 'group' => 'The network', 'order' => 41, 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $page->trail = ['/manage/overview' => t('The network')];
    return Html::div(['data-does' => 'preview'], Action::form(Actions::get('set_look'), [], ['here' => $page->address()]));
}];
