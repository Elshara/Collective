<?php
namespace Collective;

/**
 * Reads what stands behind a command: "--name=Roses", "--name Roses", or only "--cron".
 *
 *     Terminal::options(['--name=Garden Friends', '--time-zone', 'UTC', '--cron'], ['name', 'time_zone', 'cron'])  →  ['name' => 'Garden Friends', 'time_zone' => 'UTC', 'cron' => null]
 *     Terminal::options(['name'], ['name'])  →  throws
 *     Terminal::options(['--colour'], ['name'])  →  throws
 */
return function (array $arguments, array $names): array {
    $sent = [];
    for ($n = 0; $n < count($arguments); $n++) {
        if (! preg_match('/^--([a-z_-]+)(?:=(.*))?$/s', $arguments[$n], $match)) { throw new Problem(t('This is not understood: {word}', ['word' => $arguments[$n]])); }
        $name = strtr($match[1], '-', '_');
        if (! in_array($name, $names, true)) { throw new Problem(t('There is no “{name}”. “php install.php --help” shows what there is.', ['name' => "--$match[1]"])); }
        $sent[$name] = $match[2] ?? (isset($arguments[$n + 1]) && ! str_starts_with($arguments[$n + 1], '--') ? $arguments[++$n] : null);
    }
    return $sent;
};
