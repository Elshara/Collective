<?php
namespace Collective;

/**
 * Lets the server wake the network every five minutes, through the list of cron jobs of the user who has started the
 * installation. With $isOnlyAsked, it only says whether that is possible.
 *
 *     is_bool(Install::schedule(true))  →  true
 */
return function (bool $isOnlyAsked = false): bool {
    if (DIRECTORY_SEPARATOR !== '/' || ! function_exists('shell_exec') || trim((string) @shell_exec('command -v crontab 2>/dev/null')) === '') { return false; }
    $present = (string) @shell_exec('crontab -l 2>/dev/null');
    if (str_contains($present, NF_APP_BASE . '/cron.php')) { return ! $isOnlyAsked; }
    if ($isOnlyAsked) { return true; }
    $path = tempnam(sys_get_temp_dir(), 'cron');
    file_put_contents($path, rtrim($present) . ($present === '' ? '' : "\n") . '*/5 * * * * ' . escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(NF_APP_BASE . '/cron.php') . " > /dev/null 2>&1\n");
    $answer = (string) @shell_exec('crontab ' . escapeshellarg($path) . ' 2>&1 && echo done');
    unlink($path);
    return str_contains($answer, 'done');
};
