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
        'menu:file/new', 'menu:file/open',
        '-', 'deed:copy', 'deed:keep_template', 'deed:convert', 'deed:release', 'deed:replace',
        '-', 'page:import', 'page:export',
        $menu->idea?->id ? $menu->entry('at:/export?about={idea}', ['title' => t('Export only this'), 'is' => ($menu->part ?? $menu->idea)->headline(30)]) : null,
        $menu->entry('at:/export?of={list}', ['title' => t('Export this list'), 'is' => (string) ($menu->list?->facts['title'] ?? '')]),
        'run:print',
        '-', 'do:sign_out',
    ];
};
