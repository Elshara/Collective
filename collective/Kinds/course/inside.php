<?php
namespace Collective;

/**
 * Says how many lessons there are and how far the person has come.
 *
 *     $course = make('course', [], ada()); $one = make('lesson', ['place' => $course->id]); make('lesson', ['place' => $course->id]);
 *     Link::add(ben()->id, 'finished', $one->id); Person::current(ben());
 *     str_contains($course->word()->inside($course), '1 of 2 lessons')  →  true
 */
return function (Thing $course, bool $isWhole = false): Html {
    $person = Person::current();
    $lessons = $course->word()->lessons($course, $person);
    if (! $lessons) { return Html::raw(''); }
    $done = count(array_filter($lessons, static fn ($row) => $row[1]));
    $next = array_values(array_filter($lessons, static fn ($row) => ! $row[1] && $row[2]))[0][0] ?? null;
    if (! $done && ! $isWhole) { return Html::p(Text::count(count($lessons), 'One lesson', '{n} lessons'), ['class' => 'muted small']); }
    return Html::div(['class' => 'goal'], $done ? [Html::p(t('{n} of {all} lessons', ['n' => $done, 'all' => count($lessons)])), Html::progress(['max' => count($lessons), 'value' => $done, 'aria-label' => t('How far you have come')])] : null,
        $next ? Html::p(Html::a(['href' => $next->url(), 'class' => 'button main-button small-button'], $done ? t('Go on: {title}', ['title' => $next->headline(50)]) : t('Begin'))) : Html::p(Icon::show('trophy'), ' ', t('You have finished this course. Well done!')));
};
