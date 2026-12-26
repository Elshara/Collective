<?php
namespace Collective;

return ['title' => 'Mark as done', 'back' => 'Done', 'said' => 'Done', 'undone' => 'Open again', 'icon' => 'circle-check', 'order' => 8, 'group' => 'use', 'kinds' => ['*'], 'who' => ['author', 'coauthor', 'helper', 'guide', 'moderator'], 'quick' => true,
    'switch' => static fn (Idea $idea): bool => $idea->isDone(), 'fits' => static fn (Idea $idea): bool => Kind::tick($idea->word()) !== null];
