<?php
namespace Collective;

/**
 * Works out what follows from the values of an idea: calculated fields, its picture, its place on the map, its end.
 *
 *     $event = Idea::make('event', ['title' => 'Walk', 'time' => ['from' => 1000, 'to' => 2000], 'spot' => ['address' => 'Park', 'latitude' => 52.5, 'longitude' => 13.4]]);
 *     Idea::derive($event);
 *     [$event->ends, $event->latitude]  →  [2000, 52.5]
 *     $video = Idea::make('video', ['title' => 'Sowing', 'from' => 'file', 'video' => ['url' => '/files/a.mp4', 'type' => 'video/mp4', 'poster' => '/files/a.jpg']]); Idea::derive($video);
 *     $video->picture  →  '/files/a.jpg'
 */
return function (Idea $idea): void {
    foreach (Field::all($idea->kind) as $name => $field) {
        if ($field->computed) { $idea->$name = Formula::result((string) $field->formula, $idea->data + $idea->row()); continue; }
        $value = $idea->data[$name] ?? null;
        if (! is_array($value) || ! $value) { continue; }
        if ($field->type()->is('spot') && isset($value['latitude'], $value['longitude'])) { $idea->latitude = $value['latitude']; $idea->longitude = $value['longitude']; }
        elseif ($field->type()->is('span') && ! empty($value['from'])) { $idea->ends = (int) (($value['to'] ?? 0) ?: $value['from']); }
    }
    $picture = $idea->depict();
    if ($picture !== '' || $idea->kind !== 'person') { $idea->picture = $picture; }
    $idea->said = Sentence::said($idea->text);
    // What people add to the program has a name in it, which stays when the title changes
    if ($idea->name === '' && ! $idea->id && in_array($idea->kind, Words::KINDS, true) && class_exists($words = __NAMESPACE__ . '\\' . ucfirst($idea->kind) . 's') && $words::MADE) { $idea->name = Name::free(ucfirst($idea->kind) . 's', $idea->title); }
    $kind = $idea->word();
    if ($kind?->can('derive')) { $kind->derive($idea); }
    $lasts = (int) $kind?->lasts;
    if ($lasts && ! $idea->ends) { $idea->ends = ($idea->published ?: time()) + $lasts; }
};
