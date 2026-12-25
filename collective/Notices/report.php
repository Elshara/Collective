<?php
namespace Collective;

return ['title' => 'Somebody reports something', 'icon' => 'flag', 'order' => 61, 'on' => 'report', 'group' => 'Moderation', 'for' => 'moderator', 'mail' => 'now', 'joins' => true, 'opens' => '/manage/content?view=reported',
    'to' => static fn (Thing $thing) => Person::keepers($thing), 'text' => '{actor} has reported {thing}', 'many' => '{actor} and {others} have reported {thing}'];
