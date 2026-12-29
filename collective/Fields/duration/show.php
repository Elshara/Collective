<?php
namespace Collective;

/**
 * Says how long something takes, in words: "1:30" could as well be a time of the day.
 *
 *     $field = new Field('time', ['type' => 'duration']);
 *     array_map(static fn ($seconds) => (string) $field->show($seconds), [5400, 3600, 65, 1200, 100800, 1209600])  →  ['1 hour, 30 minutes', '1 hour', '1 minute, 5 seconds', '20 minutes', '1 day, 4 hours', '2 weeks']
 */
return function (Field $field, mixed $value, ?Idea $idea = null): Html {
    $seconds = (int) $value;
    if ($seconds % 86400 === 0) { return Html::join([$field->text($seconds)]); }
    $says = static fn (int $n, string $one, string $many): ?string => $n ? Text::count($n, $one, $many) : null;
    return Html::join(array_filter([$says(intdiv($seconds, 86400), '1 day', '{n} days'), $says(intdiv($seconds, 3600) % 24, '1 hour', '{n} hours'), $says(intdiv($seconds, 60) % 60, '1 minute', '{n} minutes'), $says($seconds % 60, '1 second', '{n} seconds')]), ', ');
};
