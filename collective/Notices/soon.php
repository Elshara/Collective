<?php
namespace Collective;

return ['title' => 'An event begins soon', 'icon' => 'alarm-clock', 'order' => 9, 'group' => 'Events', 'mail' => 'now', 'text' => 'Soon: {idea}, {when}',
    'values' => static fn (array $row, ?Idea $idea): array => ['when' => is_array($idea?->time) ? Time::date((int) $idea->time['from'], t('j F Y, H:i')) : '']];
