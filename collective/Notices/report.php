<?php
namespace Collective;

return ['title' => 'Somebody reports something', 'icon' => 'flag', 'order' => 61, 'on' => 'report', 'group' => 'Moderation', 'for' => 'moderator', 'mail' => 'now', 'joins' => true, 'opens' => '/manage/content?view=reported',
    'to' => static fn (Idea $idea) => Person::keepers($idea), 'text' => '{actor} has reported {idea}', 'many' => '{actor} and {others} have reported {idea}'];
