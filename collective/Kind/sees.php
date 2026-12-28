<?php
namespace Collective;

/**
 * Returns who sees every idea of a format, if whoever has built it has decided that for all of them, or nothing if everybody who adds
 * one is asked.
 *
 *     Kind::sees('photo')  →  ''
 *     $photos = Kind::own(Kinds::get('photo'), olivia()); $photos->sees = 'friends'; $photos->save();
 *     [Kind::sees('photo'), make('photo', [], ada())->audience]  →  ['friends', 'friends']
 */
return function (string $kind): string {
    $sees = (string) Kinds::find($kind)?->sees;
    return $sees === 'each' ? '' : $sees;
};
