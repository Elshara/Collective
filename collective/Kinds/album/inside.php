<?php
namespace Collective;

/**
 * Shows the first pictures of an album in a list. On its own page everything is there, see more.php.
 *
 *     $album = make('album'); $photo = make('photo', ['place' => $album->id]);
 *     str_contains($album->word()->inside($album), 'class="album-pictures"')  →  true
 *     $album->word()->inside($album, true)->isEmpty()  →  true
 */
return function (Idea $album, bool $isWhole = false): Html {
    if ($isWhole) { return Html::raw(''); }
    $find = Find::kind((array) $album->word()->holds, ['place' => $album->id, 'sort' => 'placed']);
    $ideas = array_values($find->ideas(5));
    if (! $ideas) { return Html::raw(''); }
    $rest = $find->count() - count($ideas);
    $many = count((array) $album->word()->holds) === 1 || ! $rest && count(array_unique(array_column(array_map(static fn ($idea) => ['kind' => $idea->kind], $ideas), 'kind'))) === 1 ? $ideas[0]->word()->called('count', ['n' => $rest + count($ideas)]) : Text::count($rest + count($ideas), 'One idea', '{n} ideas');
    // The title leads there as well: whoever listens hears only how many there are
    return Html::join([Html::p($many, ['class' => 'only-heard']), Html::a(['href' => $album->url(), 'class' => 'album-pictures', 'aria-hidden' => 'true', 'tabindex' => '-1'], array_map(static fn ($idea, $n) => Html::span($idea->picture === '' ? Icon::show($idea->word()->icon) : Html::img(['src' => File::resized($idea->picture, $n ? 300 : 600, '1:1'), 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async']), $rest > 0 && $n === count($ideas) - 1 ? Html::b("+$rest") : null), $ideas, array_keys($ideas)))]);
};
