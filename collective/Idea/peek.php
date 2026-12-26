<?php
namespace Collective;

/**
 * Shows in a list what is in an idea: the first pictures of an album and how much there is, or the albums and folders that
 * are attached to a post. On its own page everything is there, see shelf.php.
 *
 *     $album = make('album'); make('photo', ['place' => $album->id, 'image' => ['url' => '/files/a/b.png', 'type' => 'image/png']]); make('photo', ['place' => $album->id]);
 *     $html = (string) $album->peek();
 *     [str_contains($html, 'class="album-pictures"'), substr_count($html, '<img'), str_contains($html, '2 photos')]  →  [true, 1, true]
 *     $post = make('post'); $folder = make('folder', ['title' => 'Plans', 'place' => $post->id]);
 *     [str_contains($post->peek(), $folder->url()), $folder->peek()->isEmpty()]  →  [true, true]
 *     $collection = make('collection'); Link::add($collection->id, 'holds', make('post')->id);
 *     str_contains($collection->peek(), '1 post')  →  true
 */
return function (Idea $idea): Html {
    $kind = $idea->word();
    if (! $kind->attaches) {
        $tally = $idea->parts()['attached'] ?? [];
        if (! $tally) { return Html::raw(''); }
        // What is attached to a comment has no other page
        $most = $idea->parent ? 50 : 3;
        $rest = array_sum($tally) - $most;
        return Html::join([Html::ul(['class' => 'lines attached', 'aria-label' => $idea->label(t('Attached'))], array_map(static fn ($one) => Idea::line($one), Idea::warm((new Find($idea->within(['kinds' => array_keys($tally)])))->ideas($most)))),
            $rest > 0 ? Html::p(Html::a(t('and {n} more', ['n' => $rest]), ['href' => $idea->url(), 'aria-label' => $idea->label(t('and {n} more', ['n' => $rest]))]), ['class' => 'small']) : null]);
    }
    $many = Kind::amount($idea->tally());
    if ($many === '') { return Html::raw(''); }
    $ideas = $idea->cover ? [] : array_values((new Find($idea->within(['where' => [['picture', 'filled'], ['warning', 'empty']]])))->ideas(5));
    if (! $ideas) { return Html::p(['class' => 'muted small'], Icon::show($kind->icon), ' ', $many); }
    // The title leads there as well: whoever listens hears only how much there is
    return Html::join([Html::p($many, ['class' => 'only-heard']), Html::a(['href' => $idea->url(), 'class' => 'album-pictures', 'aria-hidden' => 'true', 'tabindex' => '-1'],
        array_map(static fn ($one, $n) => Html::span(Html::img(['src' => File::resized($one->picture, $n ? 300 : 600, '1:1'), 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async'])), $ideas, array_keys($ideas)), Html::span(['class' => 'album-count'], Icon::show($kind->icon), $many))]);
};
