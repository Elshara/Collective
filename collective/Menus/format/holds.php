<?php
namespace Collective;

/**
 * The format of what is open, with everything that can be set about it, and the ways to the others and to the look.
 *
 *     Person::current(olivia());
 *     $format = Menu::at('/events')->holds('format');
 *     [$format[0]['group'], array_column($format[0]['holds'], 'branch')]  →  ['Events', ['format/questions/event', 'format/buttons/event']]
 *     array_column(array_filter(Menu::at('/search')->holds('format'), 'is_array'), 'title')[0]  →  'New format'
 */
return function (Menu $menu): array {
    $kind = $menu->kind();
    $isShaped = $kind && (isset(Kind::offered()[$kind->name]) || $kind->name === 'person');
    return [
        $isShaped ? ['group' => $kind->name === 'person' ? t('Profiles') : $kind->called('Section'), 'holds' => $menu->holds("format/one/$kind->name")] : null,
        '-', $menu->entry('do:shape', ['title' => t('New format'), 'icon' => 'plus', 'says' => t('a few questions, and everybody can use it')]),
        ['title' => $isShaped ? t('Other formats') : t('Formats'), 'icon' => 'shapes', 'branch' => 'format/others'],
        ...Kind::library() ? $menu->pages('format') : [],
        '-', $menu->entry('page:manage_look', ['title' => t('The look of the network')]),
    ];
};
