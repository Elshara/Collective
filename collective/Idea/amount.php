<?php
namespace Collective;

/**
 * Says how much is in an album, a folder and the like. Where something is to be done, it says how far that has come.
 *
 *     $folder = make('folder'); make('post', ['place' => $folder->id]); make('photo', ['place' => $folder->id]); make('photo', ['place' => $folder->id]);
 *     $folder->amount()  →  '2 photos and 1 post'
 *     $project = make('project'); make('step', ['place' => $project->id, 'done' => 3600]); make('step', ['place' => $project->id]); make('post', ['place' => $project->id]);
 *     $project->amount()  →  '1 of 2 done'
 *     make('folder')->amount()  →  ''
 */
return function (Idea $idea): string {
    [$done, $all] = $idea->howFar();
    return $all ? t('{n} of {all} done', ['n' => Text::number($done), 'all' => Text::number($all)]) : Kind::amount($idea->tally());
};
