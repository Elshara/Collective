<?php
namespace Collective;

/**
 * Makes a link that lets others join, for a space if one is given. It works for 30 days, as often as somebody uses it.
 *
 *     $space = make('space', ['title' => 'Gardeners', 'joining' => 'invite'], ada());
 *     $link = Invitation::make(ada(), $space);
 *     Invitation::read(substr(strrchr($link, '/'), 1))  →  ['person' => ada()->id, 'place' => $space->id]
 */
return function (Person $person, ?Space $space = null, int $seconds = 2592000): string {
    $data = implode('-', [base_convert((string) $person->id, 10, 36), base_convert((string) ($space?->id ?? 0), 10, 36), base_convert((string) (time() + $seconds), 10, 36)]);
    return Request::origin() . '/invitation/' . $data . '-' . substr(Crypto::sign($data, 'invitation'), 0, 22);
};
