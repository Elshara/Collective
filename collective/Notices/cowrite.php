<?php
namespace Collective;

return ['title' => 'Somebody wants to write with me', 'icon' => 'users-round', 'order' => 12, 'on' => 'cowrite', 'mail' => 'now',
    'to' => static fn (Thing $thing) => Db::column('SELECT source FROM {link} WHERE target = ? AND relation = \'writes\' AND created >= ?', [$thing->id, time() - 10]),
    'text' => '{actor} would like to write with you: {thing}'];
