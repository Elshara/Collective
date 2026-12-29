<?php
namespace Collective;

/**
 * Everything that somebody can make: what fits into the space or album that is open comes first, then each format, their templates, and what one builds with.
 *
 *     Person::current(olivia());
 *     $new = Menu::at('/')->holds('file/new');
 *     $titles = array_column(array_filter($new, 'is_array'), 'title');
 *     [in_array('Event', $titles), array_column(array_column($new, 'holds', 'group')['To build with'], 'title')[0]]  →  [true, 'Format']
 *     Person::current(ada());
 *     array_column(array_column(Menu::at('/')->holds('file/new'), 'holds', 'group')['To build with'], 'title')  →  ['List']
 */
return function (Menu $menu): array {
    $holder = $menu->holder();
    $first = (string) $menu->kind()?->name;
    $formats = array_filter(Kind::offered(), static fn ($kind) => $kind->group !== 'building');
    // Whoever comes from the list of events probably wants to add one
    if (isset($formats[$first])) { $formats = [$first => $formats[$first]] + $formats; }
    $templates = array_map(static fn ($one) => $one['idea'] ? ['title' => $one['title'], 'icon' => (string) $one['icon'], 'says' => $one['kind']->called('One'), 'address' => '/do/build', 'sends' => ['add' => 1, 'template' => $one['name']] + ($holder ? ['place' => $holder->id] : []), 'asks' => true] : null, array_values($menu->person->id ? Template::all($menu->person) : []));
    $all = array_map(static fn ($kind) => "add:$kind->name", array_values($formats));
    $inside = $holder ? $menu->tidy(array_map(static fn ($kind) => "add:$kind->name?place=$holder->id", array_values(Kind::offered($holder)))) : [];
    return [
        $inside ? ['group' => t('In “{place}”', ['place' => $holder->headline(40)]), 'holds' => $inside] : null,
        '-', ...$inside ? [['title' => t('Somewhere else'), 'icon' => 'folder-open', 'says' => t('on your page, and not in “{place}”', ['place' => $holder->headline(40)]), 'holds' => $all]] : $all,
        '-', ['title' => t('From a template'), 'icon' => 'copy', 'holds' => $templates],
        ['group' => t('To build with'), 'holds' => [
            $menu->entry('do:shape', ['title' => t('Format'), 'icon' => 'shapes', 'says' => t('a few questions, and everybody can use it')]),
            $menu->person->may('shape_question') ? ['title' => t('Question'), 'icon' => 'text-cursor-input', 'says' => t('one more thing that a format asks for'), 'branch' => 'file/question'] : null,
            'add:page', 'add:view', 'add:action', 'add:role', 'add:reaction', 'add:measure', 'add:outlet',
        ]],
    ];
};
