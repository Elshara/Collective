<?php
namespace Collective;

return ['title' => 'I’ll do it', 'back' => 'I am doing it', 'said' => 'Thank you! Your name is there now', 'undone' => 'Your name is no longer there', 'about' => 'Others see that you take care of it', 'icon' => 'hand', 'order' => 9, 'group' => 'use', 'kinds' => ['*'], 'who' => ['author', 'coauthor', 'helper'], 'relation' => 'helps', 'isPrivate' => false, 'quick' => true,
    'fits' => static fn (Idea $idea): bool => ! $idea->isDone() && (bool) array_filter(Field::all($idea->kind), static fn ($field) => (bool) $field->helps)];
