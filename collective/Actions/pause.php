<?php
namespace Collective;

/** Pauses an import or an export, or stops repeating it. */
return ['title' => 'Pause', 'said' => 'Paused', 'icon' => 'pause', 'on' => 'thing', 'kinds' => ['import', 'export'], 'inner' => true, 'silent' => true, 'group' => 'account', 'who' => ['author', 'administrator'], 'do' => static function (Thing $work, array $values, Person $person, Outcome $outcome): void {
    $work->pause();
}];
