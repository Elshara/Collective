<?php
namespace Collective;

/**
 * What somebody can go on with: what is not finished yet, what they have made last, and the ways to everything else.
 *
 *     Person::current(ada());
 *     make('post', ['title' => 'Tea'], ada());
 *     array_column(array_filter(Menu::at('/')->holds('file/open'), 'is_array'), 'holds', 'group')['Made by me'][0]['title']  →  'Tea'
 */
return function (Menu $menu): array {
    $person = $menu->person;
    $made = $person->id ? (new Find(['person' => $person->id, 'loose' => true, 'sort' => 'newest'], $person))->ideas(8) : [];
    return [
        ['group' => t('Not finished yet'), 'holds' => $menu->begun(8)],
        ['group' => t('Made by me'), 'holds' => array_map(static fn ($idea) => "idea:$idea->id", array_values($made))],
        '-', 'page:me', 'page:me?tab=saved', 'page:me?tab=liked', 'page:me?tab=answers', 'page:me?tab=built', 'page:search',
    ];
};
