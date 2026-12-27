<?php
namespace Collective;

/** Topics with their answers and the last activity, as in a forum. */
return ['title' => 'Index', 'icon' => 'messages', 'isRegion' => true, 'about' => 'Topics with their answers and the last activity, as in a forum', 'order' => 9, 'for' => ['topic', 'question', 'article', 'note', 'post'],
    'show' => static fn (array $ideas, View $view): Html => Html::div(['class' => 'sheet', 'tabindex' => '0', 'role' => 'region', 'aria-label' => $view->facts['title'] ?? t('Topics')], Html::table(
        Html::thead(Html::tr(Html::th(t('Topic'), ['scope' => 'col']), Html::th(t('Answers'), ['scope' => 'col', 'class' => 'number']), Html::th(t('Views'), ['scope' => 'col', 'class' => 'number']), Html::th(t('Last activity'), ['scope' => 'col']))),
        Html::tbody(['data-items' => true], array_map(static fn ($idea) => Html::tr(['data-idea' => $idea->id], Html::td(Html::div(['class' => 'in-title'], Idea::avatar($idea->author(), 'small'), Html::div(Html::a($idea->headline(120), ['href' => $idea->url(), 'class' => 'title']), Html::div(['class' => 'small'], $idea->pinned ? [Icon::show('pin', t('Pinned')), ' '] : null, $idea->locked ? [Icon::show('lock', t('Closed')), ' '] : null, t('by {name}', ['name' => $idea->author()->title]))))),
            Html::td(Text::number($idea->replies), ['class' => 'number']), Html::td(Text::number($idea->views), ['class' => 'number']), Html::td(Time::show($idea->active ?: $idea->published))), $ideas))))];
