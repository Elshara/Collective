<?php
namespace Collective;

/**
 * Shows the box for ticking off something that is to be done. Whoever may not do that sees whether it is done. What has no
 * such box returns null: a post, and also a project, which is finished in its menu.
 *
 *     $step = make('step', ['title' => 'Dig'], ada());
 *     (string) $step->box()  →  '<span class="box"><svg class="icon" aria-hidden="true"><use href="' . Look::file('icons.svg') . '#check"></use></svg></span>'
 *     Person::current(ada());
 *     $html = (string) $step->box();
 *     [str_contains($html, 'action="/do/tick"'), str_contains($html, 'aria-label="Done: Dig" role="checkbox" aria-checked="false"')]  →  [true, true]
 *     [make('post')->box(), make('project')->box()]  →  [null, null]
 */
return function (Idea $idea): ?Html {
    if (Kind::tick($idea->word())?->tick !== true) { return null; }
    if (Action::fits(Actions::get('tick'), $idea)) { return Action::button('tick', $idea, ['class' => 'box', 'isBox' => true, 'inside' => Icon::show('check'), 'label' => $idea->label(t('Done'))]); }
    $isDone = $idea->isDone();
    return Html::span(['class' => ['box', $isDone ? 'is-on' : null]], Icon::show('check'), $isDone ? Html::span(t('Done') . ': ', ['class' => 'only-heard']) : null);
};
