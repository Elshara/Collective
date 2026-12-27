<?php
namespace Collective;

/**
 * Notes that an idea has been made. People and tags belong to everybody from then on: they are not noted.
 *
 *     $step = Step::take(static function () { make('post'); make('tag', ['title' => 'x']); });
 *     count($step->made)  →  1
 */
return function (Idea $idea): void {
    if (in_array($idea->kind, ['person', 'tag'], true)) { return; }
    foreach (Step::$open as $step) { $step->made[$idea->id] = true; }
};
