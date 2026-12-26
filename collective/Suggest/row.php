<?php
namespace Collective;

/**
 * Returns what a list of suggestions shows of an idea, for scripts.
 *
 *     $row = Suggest::row(ada());
 *     [$row['title'], $row['about'], $row['address'], $row['icon']]  →  ['Ada', '@ada', '/@ada', 'user']
 */
return function (Idea $idea): array {
    $isPerson = $idea instanceof Person;
    return ['id' => $isPerson ? "@$idea->name" : $idea->id, 'number' => $idea->id, 'title' => $idea->headline(80), 'about' => $isPerson ? "@$idea->name" : ($idea->kind === 'space' ? Text::count($idea->members, 'One member', '{n} members') : t((string) $idea->word()->title)),
        'icon' => (string) $idea->word()->icon, 'picture' => $idea->picture === '' ? null : File::resized($idea->picture, 96, '1:1'), 'isRound' => $isPerson, 'address' => $idea->url()];
};
