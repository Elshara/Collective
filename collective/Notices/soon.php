<?php
namespace Collective;

return ['title' => 'An event begins soon', 'icon' => 'alarm-clock', 'order' => 9, 'group' => 'Events', 'mail' => 'now', 'text' => 'Soon: {thing}, {when}',
    'values' => static fn (array $row, ?Thing $thing): array => ['when' => is_array($thing?->time) ? Time::date((int) $thing->time['from'], t('j F Y, H:i')) : '']];
