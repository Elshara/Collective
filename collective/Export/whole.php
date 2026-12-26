<?php
namespace Collective;

/**
 * Returns a thing with everything that another network of this kind needs to make the same one: its record, what is in it,
 * and what is set for it. The addresses of members are only there if somebody has asked for them.
 *
 *     $album = make('album', ['title' => 'Roses', 'pinned' => true], ada());
 *     $photo = make('photo', ['title' => 'Red', 'place' => $album->id], ada());
 *     $whole = Export::whole($album);
 *     [$whole['title'], $whole['more'], $whole['holds'] === [$photo->id]]  →  ['Roses', ['pinned' => true], true]
 *     cora();
 *     [Export::whole(cora())['more'], Export::whole(cora(), true)['email']]  →  [['role' => 'administrator'], 'cora@example.com']
 */
return static function (Thing $thing, bool $hasMails = false): array {
    $record = $thing->record();
    $isPerson = $thing->kind === 'person';
    $names = $isPerson ? Export::OF_PEOPLE : Export::OF_THINGS;
    $more = array_filter(array_replace(array_flip(array_intersect($names, array_keys($thing->data))), array_intersect_key($thing->data, array_flip($names))), static fn ($value) => $value !== null && $value !== '' && $value !== [] && $value !== false);
    if ($more) { $record['more'] = $more; }
    if ($isPerson && $thing->origin !== '') { $record['origin'] = $thing->origin; }
    elseif ($isPerson && $hasMails && ($mail = (string) Db::value('SELECT email FROM {account} WHERE screen_name = ?', [$thing->name])) !== '') { $record['email'] = $mail; }
    if ($held = $thing->held()) { $record['holds'] = $held; }
    return $record;
};
