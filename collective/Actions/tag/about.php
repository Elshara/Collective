<?php
namespace Collective;

return ['title' => 'Tag', 'said' => 'Tagged', 'about' => 'Add or remove tags', 'icon' => 'tag', 'order' => 22, 'as' => 'edit', 'kinds' => ['*'],
    'fits' => static fn (Idea $idea): bool => isset(Field::asked($idea->kind)['tags']),
    'fields' => ['add' => ['type' => 'tags', 'title' => 'Add these tags', 'ask' => 'Which tags do you want to add?', 'needs' => ['remove']], 'remove' => ['type' => 'tags', 'title' => 'Remove these tags', 'ask' => 'Which tags do you want to remove?']]];
