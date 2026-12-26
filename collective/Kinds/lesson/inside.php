<?php
namespace Collective;

/**
 * Shows the questions at the end of a lesson, and the button for whoever has finished it.
 *
 *     $lesson = make('lesson', [], ada()); Person::current(ben());
 *     str_contains($lesson->word()->inside($lesson, true), 'action="/do/finish"')  →  true
 */
return function (Thing $lesson, bool $isWhole = false): Html {
    if (! $isWhole) { return Html::raw(''); }
    $person = Person::current();
    $course = $lesson->place ? Thing::get($lesson->place) : null;
    $lessons = $course && $course->kind === 'course' ? array_values(Kinds::get('course')->lessons($course, $person)) : [];
    $at = array_search($lesson->id, array_map(static fn ($row) => $row[0]->id, $lessons), true);
    $isDone = $person->id && Link::exists($person->id, 'finished', $lesson->id);
    $before = $at ? $lessons[$at - 1][0] : null;
    $next = $at !== false ? ($lessons[$at + 1] ?? null) : null;
    return Html::join([Kinds::get('quiz')->inside($lesson, true),
        Html::nav(['class' => 'row', 'aria-label' => t('Lessons')], $before ? Html::a(['href' => $before->url(), 'class' => 'button small-button'], Icon::show('arrow-left'), $before->headline(30)) : null,
            Action::fits(Actions::get('finish'), $lesson, $person) ? Action::button('finish', $lesson, ['class' => $isDone ? 'small-button' : 'main-button small-button']) : null,
            $next && ($next[2] || $isDone) ? Html::a(['href' => $next[0]->url(), 'class' => ['button small-button', $isDone ? 'main-button' : '']], $next[0]->headline(30), Icon::show('arrow-right')) : null)]);
};
