<?php
namespace Collective;

/**
 * Understands words as a command: as whom, what, with which ideas, with which answers, and in which form.
 *
 *     $command = Command::read(['as', 'ada', 'tag', '17', '18', '--add=roses', 'as', 'json']);
 *     [$command->person, $command->word, $command->about, $command->values, $command->form]  →  ['ada', 'tag', ['17', '18'], ['add' => 'roses'], 'json']
 *
 * A name can stand before its value with a space as well, more than once, and with a point for a part of an answer.
 *
 *     Command::read(['event', '--title', 'Picnic', '--time.from=2030-05-01', '--files=a.jpg', '--files=b.jpg'])->values  →  ['title' => 'Picnic', 'time' => ['from' => '2030-05-01'], 'files' => ['a.jpg', 'b.jpg']]
 *     Command::read(['delete', '17', '--yes'])->values  →  ['yes' => 'yes']
 */
return function (array $words): Command {
    $command = new Command;
    $words = array_values(array_map('strval', $words));
    if (($words[0] ?? '') === 'as' && isset($words[1])) { $command->person = ltrim($words[1], '@'); $words = array_slice($words, 2); }
    if (count($words) > 2 && $words[count($words) - 2] === 'as' && preg_match('/^\w+$/D', end($words))) { $command->form = strtolower(end($words)); $words = array_slice($words, 0, -2); }
    for ($n = 0; $n < count($words); $n++) {
        if (! preg_match('/^--([a-z][\w.-]*)(?:=(.*))?$/isD', $words[$n], $match)) {
            if ($command->word === '') { $command->word = $words[$n]; } else { $command->about[] = $words[$n]; }
            continue;
        }
        $path = explode('.', strtolower(strtr($match[1], '-', '_')));
        $hasValue = ! in_array($path[0], ['yes', 'more'], true) && isset($words[$n + 1]) && ! preg_match('/^--[a-z]/i', $words[$n + 1]);
        $value = $match[2] ?? ($hasValue ? $words[++$n] : 'yes');
        $place = &$command->values;
        foreach (array_slice($path, 0, -1) as $part) { if (! is_array($place[$part] ?? null)) { $place[$part] = []; } $place = &$place[$part]; }
        $last = end($path);
        $place[$last] = isset($place[$last]) ? [...(array) $place[$last], $value] : $value;
        unset($place);
    }
    return $command;
};
