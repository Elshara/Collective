<?php
namespace Collective;

/**
 * Shows the pictures of an album to readers elsewhere.
 *
 *     $album = make('album'); make('photo', ['title' => 'Roses', 'place' => $album->id, 'image' => ['url' => '/files/a/b.png', 'type' => 'image/png']]);
 *     str_contains($album->abroad(), '<img src="https://network.example/files/a/b.png?width=800" alt="Roses">')  →  true
 */
return function (Thing $album): Html {
    $things = Find::kind((array) $album->word()->holds, ['place' => $album->id, 'sort' => 'placed'])->things(20);
    return Html::join(array_map(static fn ($thing) => Html::p(Html::a(['href' => $thing->url()], $thing->picture === '' ? $thing->headline() : Html::img(['src' => File::resized($thing->picture, 800), 'alt' => $thing->headline()]))), $things));
};
