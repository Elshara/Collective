<?php
namespace Collective;

/**
 * Works out what follows from the values of a thing: calculated fields, its picture, its place on the map, its end.
 *
 *     $event = Thing::make('event', ['title' => 'Walk', 'time' => ['from' => 1000, 'to' => 2000], 'spot' => ['address' => 'Park', 'latitude' => 52.5, 'longitude' => 13.4]]);
 *     Thing::derive($event);
 *     [$event->ends, $event->latitude]  →  [2000, 52.5]
 *     $photo = Thing::make('photo', ['title' => 'Rose', 'image' => ['id' => 5, 'url' => '/files/abc/rose.jpg', 'type' => 'image/jpeg']]);
 *     Thing::derive($photo);
 *     $photo->picture  →  '/files/abc/rose.jpg'
 *     $post = Thing::make('post', ['text' => '<p>Look:</p><img src="/files/x/a.png" alt="">']); Thing::derive($post);
 *     $post->picture  →  '/files/x/a.png'
 */
return function (Thing $thing): void {
    $picture = '';
    foreach (Field::all($thing->kind) as $name => $field) {
        if ($field->computed) { $thing->$name = Formula::result((string) $field->formula, $thing->data + $thing->row()); continue; }
        $value = $thing->data[$name] ?? null;
        if (! is_array($value) || ! $value) { continue; }
        if ($field->type()->is('files') && ($picture === '' || $field->main)) {
            foreach (File::list($value) as $file) { if (strpos((string) ($file['type'] ?? ''), 'image/') === 0) { $picture = $field->main ? $file['url'] : ($picture ?: $file['url']); break; } }
        } elseif ($field->type()->is('spot') && isset($value['latitude'], $value['longitude'])) { $thing->latitude = $value['latitude']; $thing->longitude = $value['longitude']; }
        elseif ($field->type()->is('span') && ! empty($value['from'])) { $thing->ends = (int) (($value['to'] ?? 0) ?: $value['from']); }
    }
    if ($picture === '' && preg_match('/<img\b[^>]*?\ssrc="([^"]+)"/i', $thing->text, $match)) { $picture = html_entity_decode($match[1]); }
    if ($picture !== '' || $thing->kind !== 'person') { $thing->picture = $picture; }
    $lasts = (int) $thing->word()?->lasts;
    if ($lasts && ! $thing->ends) { $thing->ends = ($thing->published ?: time()) + $lasts; }
};
