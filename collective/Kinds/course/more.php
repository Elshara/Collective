<?php
namespace Collective;

/**
 * Lists the lessons.
 *
 *     $course = make('course', [], ada()); make('lesson', ['title' => 'Sowing', 'place' => $course->id]); Person::current(ada());
 *     $html = (string) $course->word()->more($course);
 *     [str_contains($html, 'Sowing'), str_contains($html, "kind=lesson&amp;place=$course->id")]  →  [true, true]
 */
return function (Thing $course): Html {
    $person = Person::current();
    $lessons = $course->word()->lessons($course, $person);
    $mayChange = $person->id && $person->may('edit', $course);
    return Html::section(['class' => 'lessons-part'], Html::h2(t('Lessons')),
        $lessons ? Html::ol(['class' => 'lessons', 'data-does' => $mayChange ? 'arrange' : null, 'data-in' => $course->id], array_map(static fn ($row) => Html::li(['data-thing' => $row[0]->id, 'class' => $row[1] ? 'is-done' : null], Icon::show($row[1] ? 'circle-check' : ($row[2] ? 'play' : 'lock')),
            $row[2] ? Html::a($row[0]->title, ['href' => $row[0]->url()]) : Html::span($row[0]->title, ' ', Html::small(t('opens when the lesson before is finished'), ['class' => 'muted'])), $row[1] ? Html::span(t('Finished'), ['class' => 'only-heard']) : null), array_values($lessons))) : Html::p(t('There are no lessons yet.'), ['class' => 'muted']),
        $mayChange ? Html::p(Html::a(['href' => "/do/publish?kind=lesson&place=$course->id", 'class' => 'button small-button', 'data-does' => 'ask'], Icon::show('plus'), t('Add a lesson'))) : null);
};
