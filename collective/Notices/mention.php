<?php
namespace Collective;

return ['title' => 'Somebody mentions me', 'icon' => 'at-sign', 'order' => 3, 'on' => ['publish', 'reply', 'share', 'release', 'approve', 'edit'], 'mail' => 'now',
    'to' => static fn (Thing $thing) => $thing->state !== 'public' ? [] : Db::column('SELECT target FROM {link} WHERE source = ? AND relation = \'mentions\' AND created >= ?', [$thing->id, time() - 10]),
    'fits' => static fn (Person $to, Thing $thing, Person $actor) => $actor->allowed('mention', $to),
    'text' => '{actor} mentions you: {thing}'];
