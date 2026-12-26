<?php
namespace Collective;

return ['title' => 'Something I want to do is due soon', 'icon' => 'alarm-clock', 'order' => 14, 'mail' => 'now', 'text' => 'Until {when}: {idea}',
    'values' => static fn (array $row, ?Idea $idea): array => ['when' => $idea?->ends ? Time::date($idea->ends, t('j F Y, H:i')) : '']];
