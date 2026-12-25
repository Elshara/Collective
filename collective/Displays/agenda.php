<?php
namespace Collective;

/** Dates one below the other, with a leaf from the calendar for each. */
return ['title' => 'Agenda', 'icon' => 'calendar-range', 'order' => 7, 'needs' => ['span', 'date'],
    'show' => static fn (array $things, View $view): Html => Html::div(['class' => 'card', 'data-items' => true], array_map(static function ($thing) {
        $time = (int) ($thing->time['from'] ?? $thing->date ?? $thing->taken ?? $thing->published);
        return Html::article(['class' => 'day', 'data-thing' => $thing->id], Html::div(['class' => 'day-leaf', 'aria-hidden' => 'true'], Html::span(Time::date($time, 'M')), Html::b(Time::date($time, 'j'))),
            Html::div(['class' => 'grow'], Html::h3(Html::a($thing->headline(120), ['href' => $thing->url()])), Html::p(['class' => 'muted small'], $thing->facts(['time', 'date', 'spot', 'online', 'price']), $thing->members ? ' · ' . Text::count($thing->members, 'One person comes', '{n} people come') : null)));
    }, $things))];
