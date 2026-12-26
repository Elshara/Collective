<?php
namespace Collective;

/**
 * Returns what a list of suggestions shows of a thing, for scripts.
 *
 *     $row = Suggest::row(ada());
 *     [$row['title'], $row['about'], $row['address'], $row['icon']]  →  ['Ada', '@ada', '/@ada', 'user']
 */
return function (Thing $thing): array {
    $isPerson = $thing instanceof Person;
    return ['id' => $isPerson ? "@$thing->name" : $thing->id, 'number' => $thing->id, 'title' => $thing->headline(80), 'about' => $isPerson ? "@$thing->name" : ($thing->kind === 'space' ? Text::count($thing->members, 'One member', '{n} members') : t((string) $thing->word()->title)),
        'icon' => (string) $thing->word()->icon, 'picture' => $thing->picture === '' ? null : File::resized($thing->picture, 96, '1:1'), 'isRound' => $isPerson, 'address' => $thing->url()];
};
