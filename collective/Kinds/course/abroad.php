<?php
namespace Collective;

/**
 * Lists the lessons of a course for readers elsewhere.
 *
 *     $course = make('course'); make('lesson', ['title' => 'Soil', 'place' => $course->id]);
 *     str_contains($course->abroad(), 'Soil</a></li></ol>')  →  true
 */
return function (Thing $course): Html {
    $lessons = $course->word()->lessons($course, Person::current());
    return $lessons ? Html::ol(array_map(static fn ($row) => Html::li(Html::a($row[0]->headline(), ['href' => $row[0]->url()])), $lessons)) : Html::raw('');
};
