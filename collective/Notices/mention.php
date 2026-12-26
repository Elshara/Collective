<?php
namespace Collective;

return ['title' => 'Somebody mentions me', 'icon' => 'at-sign', 'order' => 3, 'on' => ['publish', 'reply', 'share', 'release', 'approve', 'edit'], 'mail' => 'now',
    'to' => static fn (Idea $idea) => $idea->state !== 'public' ? [] : Db::column('SELECT target FROM {link} WHERE source = ? AND relation = \'mentions\' AND created >= ?', [$idea->id, time() - 10]),
    'fits' => static fn (Person $to, Idea $idea, Person $actor) => $actor->allowed('mention', $to),
    'text' => '{actor} mentions you: {idea}'];
