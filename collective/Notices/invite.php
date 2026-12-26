<?php
namespace Collective;

return ['title' => 'Somebody invites me', 'icon' => 'mail-plus', 'order' => 21, 'on' => 'invite', 'group' => 'People', 'mail' => 'now',
    'to' => static fn (Idea $idea) => Db::column('SELECT target FROM {link} WHERE source = ? AND relation = \'invites\' AND created >= ?', [$idea->id, time() - 10]),
    'text' => '{actor} invites you: {idea}'];
