<?php
namespace Collective;

/**
 * Returns what belongs to an idea for people who read it somewhere else: what its kind adds, such as the answers of a poll,
 * and what is in it. Photos are there as pictures, everything else as a list of links.
 *
 *     $album = make('album', ['title' => 'Summer']); $photo = make('photo', ['title' => 'Roses', 'place' => $album->id, 'image' => ['url' => '/files/a/b.png', 'type' => 'image/png']]);
 *     (string) $album->enclosed()  →  '<p><a href="' . $photo->url() . '"><img src="/files/a/b.png?width=800" alt="Roses"></a></p>'
 *     $folder = make('folder'); make('post', ['title' => 'Bees', 'place' => $folder->id]); $album->place = $folder->id; $album->save();
 *     [str_contains($folder->enclosed(), '>Bees</a></li>'), str_contains($folder->enclosed(), '>Summer</a> (1 photo)</li>')]  →  [true, true]
 *     make('post')->enclosed()->isEmpty()  →  true
 */
return function (Idea $idea): Html {
    $kind = $idea->word();
    if ($kind->can('enclosed')) { return $kind->enclosed($idea); }
    $pictures = $links = [];
    $tally = array_merge(...array_values($idea->parts()));
    foreach ($tally ? Idea::warm((new Find($idea->within(['kinds' => array_keys($tally)])))->ideas(20)) : [] as $one) {
        if ($one->picture !== '' && $one->word()->isPart) { $pictures[] = Html::p(Html::a(['href' => $one->url()], Html::img(['src' => File::resized($one->picture, 800), 'alt' => $one->headline()]))); continue; }
        $many = $one->word()->attaches ? Kind::amount($one->tally()) : '';
        $links[] = Html::li(Html::a($one->headline(100), ['href' => $one->url()]), $many === '' ? null : " ($many)");
    }
    $rest = array_sum($tally) - count($pictures) - count($links);
    return Html::join([$kind->can('abroad') ? $kind->abroad($idea) : null, $pictures, $links ? Html::ul($links) : null, $rest > 0 ? Html::p(Html::a(t('and {n} more', ['n' => $rest]), ['href' => $idea->url()])) : null]);
};
