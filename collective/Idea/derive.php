<?php
namespace Collective;

/**
 * Works out what follows from the values of an idea: calculated fields, its picture, its place on the map, its end.
 *
 *     $event = Idea::make('event', ['title' => 'Walk', 'time' => ['from' => 1000, 'to' => 2000], 'spot' => ['address' => 'Park', 'latitude' => 52.5, 'longitude' => 13.4]]);
 *     Idea::derive($event);
 *     [$event->ends, $event->latitude]  →  [2000, 52.5]
 *     $photo = Idea::make('photo', ['title' => 'Rose', 'image' => ['id' => 5, 'url' => '/files/abc/rose.jpg', 'type' => 'image/jpeg']]);
 *     Idea::derive($photo);
 *     $photo->picture  →  '/files/abc/rose.jpg'
 *     $video = Idea::make('video', ['title' => 'Sowing', 'from' => 'file', 'video' => ['url' => '/files/a.mp4', 'type' => 'video/mp4', 'poster' => '/files/a.jpg']]); Idea::derive($video);
 *     $video->picture  →  '/files/a.jpg'
 *     $post = Idea::make('post', ['text' => '<p>Look:</p><img src="/files/x/a.png" alt="">']); Idea::derive($post);
 *     $post->picture  →  '/files/x/a.png'
 */
return function (Idea $idea): void {
    $picture = '';
    foreach (Field::all($idea->kind) as $name => $field) {
        if ($field->computed) { $idea->$name = Formula::result((string) $field->formula, $idea->data + $idea->row()); continue; }
        $value = $idea->data[$name] ?? null;
        if (! is_array($value) || ! $value) { continue; }
        if ($field->type()->is('files') && ($picture === '' || $field->main)) {
            foreach (File::list($value) as $file) {
                $shows = str_starts_with((string) ($file['type'] ?? ''), 'image/') ? $file['url'] : (string) ($file['poster'] ?? '');
                if ($shows !== '') { $picture = $field->main ? $shows : ($picture ?: $shows); break; }
            }
        } elseif ($field->type()->is('spot') && isset($value['latitude'], $value['longitude'])) { $idea->latitude = $value['latitude']; $idea->longitude = $value['longitude']; }
        elseif ($field->type()->is('span') && ! empty($value['from'])) { $idea->ends = (int) (($value['to'] ?? 0) ?: $value['from']); }
    }
    if ($picture === '') { $picture = Markup::picture($idea->player()?->html() ?? $idea->text); }
    if ($picture !== '' || $idea->kind !== 'person') { $idea->picture = $picture; }
    $idea->said = Sentence::said($idea->text);
    // What people add to the program has a name in it, which stays when the title changes
    if ($idea->name === '' && ! $idea->id && in_array($idea->kind, Words::KINDS, true) && class_exists($words = __NAMESPACE__ . '\\' . ucfirst($idea->kind) . 's') && $words::MADE) { $idea->name = Name::free(ucfirst($idea->kind) . 's', $idea->title); }
    $kind = $idea->word();
    if ($kind?->can('derive')) { $kind->derive($idea); }
    $lasts = (int) $kind?->lasts;
    if ($lasts && ! $idea->ends) { $idea->ends = ($idea->published ?: time()) + $lasts; }
};
