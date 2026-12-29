<?php
namespace Collective;

/**
 * What can be made and opened, and what goes in and out.
 *
 *     Person::current(ada());
 *     array_column(array_filter(Menu::at('/')->holds('file'), 'is_array'), 'title')[0]  →  'Write something'
 */
return function (Menu $menu): array {
    return [
        $menu->entry('page:add', ['title' => t('Write something'), 'icon' => 'pencil']),
        ['title' => t('New'), 'icon' => 'plus', 'says' => t('a post, a page, a format: whatever can be made here'), 'branch' => 'file/new'],
        ['title' => t('Open'), 'icon' => 'folder-open', 'says' => t('what you have begun, made or saved, and everything that a search finds'), 'branch' => 'file/open'],
        '-', 'deed:copy', 'deed:keep_template', 'deed:convert', 'deed:release', 'deed:replace',
        '-', 'page:import', 'page:export', 'run:print',
        '-', 'do:sign_out',
    ];
};
