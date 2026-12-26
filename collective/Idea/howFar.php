<?php
namespace Collective;

/**
 * Returns how far something has come: how many of the things in it that can be ticked off are done, and how many there are.
 *
 *     $project = make('project');
 *     $project->howFar()  →  [0, 0]
 *     make('step', ['place' => $project->id, 'done' => 3600]); make('step', ['place' => $project->id]); make('step', ['place' => $project->id]); make('post', ['place' => $project->id]);
 *     $project->howFar()  →  [1, 3]
 *     make('post')->howFar()  →  [0, 0]
 */
return function (Idea $idea): array {
    $all = array_sum(array_filter($idea->tally(), static fn ($kind) => Kind::tick(Kinds::get($kind))?->tick === true, ARRAY_FILTER_USE_KEY));
    return [$all ? min($all, (int) (Idea::$tallies[Person::current()->id][$idea->id]['*'] ?? 0)) : 0, $all];
};
