<?php
namespace Collective;

return ['title' => 'Somebody counts on my help', 'icon' => 'hand', 'order' => 13, 'on' => ['publish', 'edit', 'change', 'accept', 'approve'], 'mail' => 'now',
    'to' => static fn (?Idea $idea): array => $idea ? Db::column('SELECT source FROM {link} WHERE target = ? AND relation = \'helps\' AND created >= ?', [$idea->id, time() - 10]) : [],
    'text' => '{actor} counts on you: {idea}'];
