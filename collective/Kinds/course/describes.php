<?php
namespace Collective;

/**
 * Adds who offers the course and what is in it.
 *
 *     $course = make('course', ['title' => 'Roses'], ada()); make('lesson', ['title' => 'Sowing', 'place' => $course->id]);
 *     [Thing::described($course)['provider']['name'], Thing::described($course)['hasPart'][0]['name']]  →  [(string) Setting::get('name'), 'Sowing']
 */
return function (Thing $course, \Closure $full): array {
    $lessons = Find::kind('lesson', ['place' => $course->id, 'sort' => 'placed'], Person::guest())->things(50);
    return ['provider' => ['@type' => 'Organization', 'name' => (string) Setting::get('name'), 'url' => Request::origin() . '/'], 'hasCourseInstance' => ['@type' => 'CourseInstance', 'courseMode' => 'Online', 'courseWorkload' => 'PT' . max(1, count($lessons)) . 'H'],
        'hasPart' => array_values(array_map(static fn ($lesson) => ['@type' => 'LearningResource', 'name' => $lesson->title, 'url' => $lesson->url(true)], $lessons)) ?: null];
};
