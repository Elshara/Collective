<?php
namespace Collective;

/**
 * Shows what has been pinned in a space, above everything else.
 *
 *     $space = make('space', ['title' => 'Gardeners']); make('post', ['title' => 'Read this first', 'place' => $space->id, 'pinned' => 1]);
 *     str_contains(Space::pinned($space), 'Read this first')  →  true
 *     Space::pinned(make('space', ['title' => 'Empty']))->isEmpty()  →  true
 */
return function (Space $space): Html {
    $ideas = (new Find(['place' => $space->id, 'deep' => true, 'where' => [['pinned', 'yes']], 'sort' => 'newest']))->ideas(5);
    return $ideas ? Html::section(['class' => 'card', 'aria-label' => t('Pinned')], Html::ul(['class' => 'lines'], array_map(static fn ($idea) => Html::li(['class' => 'line'], Icon::show('pin'), Html::a($idea->headline(120), ['href' => $idea->url(), 'class' => 'title']), Html::span($idea->author()->title, ['class' => 'muted numbers'])), $ideas))) : Html::raw('');
};
