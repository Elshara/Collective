<?php
namespace Collective;

/** Pauses an import or an export, or stops repeating it. */
return ['title' => 'Pause', 'said' => 'Paused', 'icon' => 'pause', 'on' => 'idea', 'kinds' => ['import', 'export'], 'inner' => true, 'silent' => true, 'group' => 'account', 'who' => ['author', 'administrator'], 'do' => static function (Idea $work, array $values, Person $person, Outcome $outcome): void {
    $work->pause();
}];
