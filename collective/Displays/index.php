<?php
namespace Collective;

/** Topics with their answers and the last activity, as in a forum. */
return ['title' => 'Index', 'icon' => 'messages', 'order' => 9, 'for' => ['topic', 'question', 'article', 'note', 'post'],
    'show' => static fn (array $things, View $view): Html => Html::div(['class' => 'sheet', 'tabindex' => '0', 'role' => 'region', 'aria-label' => $view->facts['title'] ?? t('Topics')], Html::table(
        Html::thead(Html::tr(Html::th(t('Topic'), ['scope' => 'col']), Html::th(t('Answers'), ['scope' => 'col', 'class' => 'number']), Html::th(t('Views'), ['scope' => 'col', 'class' => 'number']), Html::th(t('Last activity'), ['scope' => 'col']))),
        Html::tbody(['data-items' => true], array_map(static fn ($thing) => Html::tr(['data-thing' => $thing->id], Html::td(Html::div(['class' => 'in-title'], Thing::avatar($thing->author(), 'small'), Html::div(Html::a($thing->headline(120), ['href' => $thing->url(), 'class' => 'title']), Html::div(['class' => 'small'], $thing->pinned ? [Icon::show('pin', t('Pinned')), ' '] : null, $thing->locked ? [Icon::show('lock', t('Closed')), ' '] : null, t('by {name}', ['name' => $thing->author()->title]))))),
            Html::td(Text::number($thing->replies), ['class' => 'number']), Html::td(Text::number($thing->views), ['class' => 'number']), Html::td(Time::show($thing->active ?: $thing->published))), $things))))];
