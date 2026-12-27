<?php
namespace Collective;

/** Dates one below the other, with a leaf from the calendar for each. */
return ['title' => 'Agenda', 'icon' => 'calendar-range', 'about' => 'Dates one below the other', 'order' => 7, 'needs' => ['span', 'date'],
    'show' => static fn (array $ideas, View $view): Html => Html::div(['class' => 'card', 'data-items' => true], array_map(static function ($idea) {
        $time = (int) ($idea->time['from'] ?? $idea->date ?? $idea->taken ?? $idea->published);
        return Html::article(['class' => 'day', 'data-idea' => $idea->id], Html::div(['class' => 'day-leaf', 'aria-hidden' => 'true'], Html::span(Time::date($time, 'M')), Html::b(Time::date($time, 'j'))),
            Html::div(['class' => 'grow'], Html::h3(Html::a($idea->headline(120), ['href' => $idea->url(), 'rel' => 'bookmark'])), Html::p(['class' => 'muted small'], $idea->facts(['time', 'date', 'spot', 'online', 'price']), $idea->members ? ' · ' . Text::count($idea->members, 'One person comes', '{n} people come') : null)));
    }, $ideas))];
