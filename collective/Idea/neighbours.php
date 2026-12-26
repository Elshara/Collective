<?php
namespace Collective;

/**
 * Shows the ways to what stands before and after an idea in the album, folder or project that it is in. The order is that of
 * its page, and what the person may not see is passed over.
 *
 *     $album = make('album', ['title' => 'Summer'], ada());
 *     [$red, $white, $blue] = array_map(static fn ($title) => make('photo', ['title' => $title, 'place' => $album->id], ada()), ['Red', 'White', 'Blue']);
 *     $html = (string) $white->neighbours();
 *     [str_contains($html, "href=\"/photos/$red->id-red\" rel=\"prev\""), str_contains($html, '2 of 3'), str_contains($html, "href=\"/photos/$blue->id-blue\" rel=\"next\"")]  →  [true, true, true]
 *     str_contains($red->neighbours(), 'rel="prev"')  →  false
 *     make('photo')->neighbours()->isEmpty()  →  true
 *
 * The steps of a project are among themselves, and the diary of the project as well.
 *
 *     $project = make('project', [], ada());
 *     [$dig, $post, $fill] = [make('step', ['title' => 'Dig', 'place' => $project->id], ada()), make('post', ['place' => $project->id], ada()), make('step', ['title' => 'Fill', 'place' => $project->id], ada())];
 *     [str_contains($dig->neighbours(), '1 of 2'), str_contains($dig->neighbours(), 'Next: Fill'), $post->neighbours()->isEmpty()]  →  [true, true, true]
 */
return function (Idea $idea): Html {
    $holder = $idea->place && ! $idea->parent ? Idea::get($idea->place) : null;
    if (! $holder || $holder instanceof Space || $holder instanceof Person || ! Person::current()->sees($holder)) { return Html::raw(''); }
    $part = array_key_first(array_filter($holder->parts(), static fn ($tally) => isset($tally[$idea->kind])));
    if ($part === null) { return Html::raw(''); }
    $sort = ($part === '*' ? $holder->sort : '') ?: ($holder->word()->shows[$part]['sort'] ?? 'placed');
    $ids = (new Find($holder->within(['kinds' => array_keys($holder->parts()[$part]), 'sort' => $sort]), Person::current()))->ids(2000);
    $at = array_search($idea->id, $ids, true);
    if ($at === false || count($ids) < 2) { return Html::raw(''); }
    $way = static fn (?Idea $one, string $rel, string $icon, string $label): Html => $one ? Html::a(['href' => $one->url(), 'rel' => $rel, 'class' => 'button small-button', 'aria-label' => $one->label($label)],
        $rel === 'prev' ? Icon::show($icon) : null, Html::span($one->headline(60)), $rel === 'next' ? Icon::show($icon) : null) : Html::span();
    return Html::nav(['class' => 'neighbours', 'aria-label' => t('In “{title}”', ['title' => $holder->headline(60)])],
        $way(Idea::get($ids[$at - 1] ?? 0), 'prev', 'arrow-left', t('Before')), Html::span(t('{n} of {all}', ['n' => Text::number($at + 1), 'all' => Text::number(count($ids))]), ['class' => 'muted']), $way(Idea::get($ids[$at + 1] ?? 0), 'next', 'arrow-right', t('Next')));
};
