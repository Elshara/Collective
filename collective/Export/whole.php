<?php
namespace Collective;

/**
 * Returns an idea with everything that another network of this kind needs to make the same one: its record, what is in it,
 * and what is set for it. The addresses of members are only there if somebody has asked for them.
 *
 *     $album = make('album', ['title' => 'Roses', 'pinned' => true], ada());
 *     $photo = make('photo', ['title' => 'Red', 'place' => $album->id], ada());
 *     $whole = Export::whole($album);
 *     [$whole['title'], $whole['more'], $whole['holds'] === [$photo->id]]  →  ['Roses', ['pinned' => true], true]
 *     cora();
 *     [Export::whole(cora())['more'], Export::whole(cora(), true)['email']]  →  [['role' => 'administrator'], 'cora@example.com']
 */
return static function (Idea $idea, bool $hasMails = false): array {
    $record = $idea->record();
    $isPerson = $idea->kind === 'person';
    $names = $isPerson ? Export::OF_PEOPLE : Export::OF_IDEAS;
    $more = array_filter(array_replace(array_flip(array_intersect($names, array_keys($idea->data))), array_intersect_key($idea->data, array_flip($names))), static fn ($value) => $value !== null && $value !== '' && $value !== [] && $value !== false);
    if ($more) { $record['more'] = $more; }
    if ($isPerson && $idea->origin !== '') { $record['origin'] = $idea->origin; }
    elseif ($isPerson && $hasMails && ($mail = (string) Db::value('SELECT email FROM {account} WHERE screen_name = ?', [$idea->name])) !== '') { $record['email'] = $mail; }
    if ($held = $idea->held()) { $record['holds'] = $held; }
    return $record;
};
