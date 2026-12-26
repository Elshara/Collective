<?php
namespace Collective;

/**
 * Shows the first pictures of an album in a list. On its own page everything is there, see more.php.
 *
 *     $album = make('album'); $photo = make('photo', ['place' => $album->id]);
 *     str_contains($album->word()->inside($album), 'class="album-pictures"')  →  true
 *     $album->word()->inside($album, true)->isEmpty()  →  true
 */
return function (Thing $album, bool $isWhole = false): Html {
    if ($isWhole) { return Html::raw(''); }
    $find = Find::kind((array) $album->word()->holds, ['place' => $album->id, 'sort' => 'placed']);
    $things = array_values($find->things(5));
    if (! $things) { return Html::raw(''); }
    $rest = $find->count() - count($things);
    return Html::a(['href' => $album->url(), 'class' => 'album-pictures', 'aria-label' => t('Open the album {title}', ['title' => $album->title])], array_map(static fn ($thing, $n) => Html::span($thing->picture === '' ? Icon::show($thing->word()->icon) : Html::img(['src' => File::resized($thing->picture, $n ? 300 : 600, '1:1'), 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async']), $rest > 0 && $n === count($things) - 1 ? Html::b("+$rest") : null), $things, array_keys($things)));
};
