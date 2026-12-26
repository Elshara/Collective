<?php
namespace Collective;

return ['title' => 'When?', 'about' => 'A day, a time, or “in spring”', 'icon' => 'calendar', 'order' => 4, 'says' => 'when, since when, until when', 'after' => 'on, since, until, till, before, after, during, every, next, last',
    'offers' => static fn (): array => array_keys(Time::names()),
    'number' => static function (string $text): ?float {
        $time = Time::read(Time::names()[$text] ?? $text);
        return $time === null ? null : (float) $time;
    }];
