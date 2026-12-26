<?php
namespace Collective;

/**
 * Shows the pictures of an album to readers elsewhere.
 *
 *     $album = make('album'); make('photo', ['title' => 'Roses', 'place' => $album->id, 'image' => ['url' => '/files/a/b.png', 'type' => 'image/png']]);
 *     str_contains($album->abroad(), '<img src="https://network.example/files/a/b.png?width=800" alt="Roses">')  →  true
 */
return function (Idea $album): Html {
    $ideas = Find::kind((array) $album->word()->holds, ['place' => $album->id, 'sort' => 'placed'])->ideas(20);
    return Html::join(array_map(static fn ($idea) => Html::p(Html::a(['href' => $idea->url()], $idea->picture === '' ? $idea->headline() : Html::img(['src' => File::resized($idea->picture, 800), 'alt' => $idea->headline()]))), $ideas));
};
