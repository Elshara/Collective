<?php
namespace Collective;

/** What is to be done, with boxes to tick: first what is still open, and behind one click what is done. */
return ['title' => 'Steps to tick off', 'icon' => 'list-checks', 'about' => 'What is to be done, with boxes to tick', 'order' => 5, 'needs' => ['done'],
    'show' => static function (array $ideas, View $view): Html {
        $done = array_filter(Idea::warm($ideas), static fn ($idea) => $idea->isDone());
        $open = array_udiff($ideas, $done, static fn ($a, $b) => $a->id <=> $b->id);
        $list = static fn (array $of) => Html::ul(['class' => 'lines card', 'data-items' => true], array_map(static fn ($idea) => Idea::line($idea, $view->menu($idea)), $of));
        // How far everything has come can only be said where everything is
        $isAll = $view->page === 1 && count($ideas) < $view->size();
        return Html::join([
            $isAll ? Html::div(['class' => 'how-far'], Html::p(t('{n} of {all} done', ['n' => Text::number(count($done)), 'all' => Text::number(count($ideas))])), Html::progress(['max' => count($ideas), 'value' => count($done), 'aria-hidden' => 'true'])) : null,
            $open ? $list($open) : Html::p(['class' => 'all-done'], Icon::show('party-popper'), ' ', t('Everything here is done.')),
            $done ? Html::details(['class' => 'more'], Html::summary(t('What is done')), $list($done)) : null]);
    }];
