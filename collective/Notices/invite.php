<?php
namespace Collective;

return ['title' => 'Somebody invites me', 'icon' => 'mail-plus', 'order' => 21, 'on' => 'invite', 'group' => 'People', 'mail' => 'now',
    'to' => static fn (Thing $thing) => Db::column('SELECT target FROM {link} WHERE source = ? AND relation = \'invites\' AND created >= ?', [$thing->id, time() - 10]),
    'text' => '{actor} invites you: {thing}'];
