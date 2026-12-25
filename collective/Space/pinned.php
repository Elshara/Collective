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
    $things = (new Find(['place' => $space->id, 'deep' => true, 'where' => [['pinned', 'yes']], 'sort' => 'newest']))->things(5);
    return $things ? Html::section(['class' => 'card', 'aria-label' => t('Pinned')], Html::ul(['class' => 'lines'], array_map(static fn ($thing) => Html::li(['class' => 'line'], Icon::show('pin'), Html::a($thing->headline(120), ['href' => $thing->url(), 'class' => 'title']), Html::span($thing->author()->title, ['class' => 'muted numbers'])), $things))) : Html::raw('');
};
