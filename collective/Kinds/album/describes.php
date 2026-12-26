<?php
namespace Collective;

/**
 * Adds the pictures of the album.
 *
 *     $album = make('album'); make('photo', ['title' => 'Our garden', 'place' => $album->id, 'image' => ['url' => '/files/a.jpg', 'type' => 'image/jpeg']]);
 *     Thing::described($album)['associatedMedia'][0]['name']  →  'Our garden'
 */
return function (Thing $album, \Closure $full): array {
    $things = array_filter(Find::kind((array) $album->word()->holds, ['place' => $album->id, 'sort' => 'placed'], Person::guest())->things(20), static fn ($thing) => $thing->picture !== '');
    return $things ? ['@type' => 'ImageGallery', 'associatedMedia' => array_values(array_map(static fn ($thing) => ['@type' => 'ImageObject', 'name' => $thing->headline(), 'contentUrl' => $full($thing->picture), 'url' => $thing->url(true)], $things))] : [];
};
