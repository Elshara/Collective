<?php
namespace Collective;

/**
 * Returns the idea of which this one is a part by its nature: the project of a step, the course of a lesson. What is only
 * somewhere, such as a photo in an album or a project in a space, returns null.
 *
 *     $project = make('project', ['place' => make('space')->id]); $step = make('step', ['place' => $project->id]);
 *     [$step->belongsTo() === $project, $project->belongsTo(), make('photo', ['place' => $project->id])->belongsTo(), make('step')->belongsTo()]  →  [true, null, null, null]
 */
return function (Idea $idea): ?Idea {
    return $idea->place && $idea->word()->places ? Idea::get($idea->place) : null;
};
