<?php
namespace Collective;

return ['title' => 'Somebody wants to write with me', 'icon' => 'users-round', 'order' => 12, 'on' => 'cowrite', 'mail' => 'now',
    'to' => static fn (Idea $idea) => Db::column('SELECT source FROM {link} WHERE target = ? AND relation = \'writes\' AND created >= ?', [$idea->id, time() - 10]),
    'text' => '{actor} would like to write with you: {idea}'];
