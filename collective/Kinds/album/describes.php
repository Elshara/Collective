<?php
namespace Collective;

/**
 * Adds the pictures of the album.
 *
 *     $album = make('album'); make('photo', ['title' => 'Our garden', 'place' => $album->id, 'image' => ['url' => '/files/a.jpg', 'type' => 'image/jpeg']]);
 *     Idea::described($album)['associatedMedia'][0]['name']  →  'Our garden'
 */
return function (Idea $album, \Closure $full): array {
    $ideas = array_filter(Find::kind((array) $album->word()->holds, ['place' => $album->id, 'sort' => 'placed'], Person::guest())->ideas(20), static fn ($idea) => $idea->picture !== '');
    return $ideas ? ['@type' => 'ImageGallery', 'associatedMedia' => array_values(array_map(static fn ($idea) => ['@type' => 'ImageObject', 'name' => $idea->headline(), 'contentUrl' => $full($idea->picture), 'url' => $idea->url(true)], $ideas))] : [];
};
