<?php
namespace Collective;

/**
 * Where an idea is already, as far as the person can change that. Several ideas can be in different places: then nothing is
 * ticked, and they are only added.
 *
 *     Person::current(ada()); $album = make('album', [], ada()); $photo = make('photo', ['place' => $album->id], ada()); $list = make('collection', [], ada()); $list->add($photo); make('collection', [], ben())->add($photo);
 *     Actions::get('collect')->before([$photo], []) === ['into' => ["$album->id", "$list->id"], 'was' => "$album->id,$list->id"]  →  true
 *     Actions::get('collect')->before([$photo, $album], [])  →  []
 */
return function (array $ideas, array $values): array {
    if (count($ideas) !== 1) { return []; }
    $idea = reset($ideas);
    $person = Person::current();
    $in = array_keys(array_filter($idea->homes(), static fn ($one) => $one->word()->attaches && $person->may('fill', $one) && Action::fits(Actions::get('take_out'), $idea, $person, ['in' => $one->id])));
    return ['into' => array_map('strval', $in), 'was' => implode(',', $in)];
};
