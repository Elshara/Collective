<?php
namespace Collective;

/**
 * Says why somebody cannot open a lesson yet, or returns null.
 *
 *     $course = make('course', ['order_of' => true], ada()); make('lesson', ['title' => 'One', 'place' => $course->id]); $two = make('lesson', ['title' => 'Two', 'place' => $course->id]);
 *     [$two->word()->closed($two, ada()), (string) $two->word()->closed($two, ben())]  →  [null, 'Finish the lesson before this one first.']
 */
return function (Thing $lesson, Person $person): ?Html {
    $course = $lesson->place ? Thing::get($lesson->place) : null;
    if (! $course || ! $course->order_of) { return null; }
    $row = Kinds::get('course')->lessons($course, $person)[$lesson->id] ?? null;
    return ! $row || $row[2] ? null : Html::join([t('Finish the lesson before this one first.')]);
};
