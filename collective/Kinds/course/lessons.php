<?php
namespace Collective;

/**
 * Returns the lessons of a course in their order, and what is true for a person: number => [Thing, is finished, is open].
 *
 *     $course = make('course', ['order_of' => true], ada()); $one = make('lesson', ['title' => 'One', 'place' => $course->id]); $two = make('lesson', ['title' => 'Two', 'place' => $course->id]);
 *     array_map(static fn ($row) => [$row[0]->title, $row[1], $row[2]], array_values($course->word()->lessons($course, ben())))  →  [['One', false, true], ['Two', false, false]]
 *     Link::add(ben()->id, 'finished', $one->id);
 *     array_map(static fn ($row) => [$row[1], $row[2]], array_values($course->word()->lessons($course, ben())))  →  [[true, true], [false, true]]
 */
return function (Thing $course, Person $person): array {
    $finished = $person->id ? array_flip(Link::targets($person->id, 'finished')) : [];
    $isFree = ! $course->order_of || $course->person === $person->id || $person->id && $person->may('edit', $course);
    $lessons = [];
    $wasFinished = true;
    foreach (Find::kind('lesson', ['place' => $course->id, 'sort' => 'placed'], $person)->things(500) as $id => $lesson) {
        $isFinished = isset($finished[$id]);
        $lessons[$id] = [$lesson, $isFinished, $isFree || $wasFinished || $isFinished];
        $wasFinished = $isFinished;
    }
    return $lessons;
};
