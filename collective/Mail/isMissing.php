<?php
namespace Collective;

/**
 * Whether this host cannot send e-mail by itself, because PHP may not do it or the program for it is missing.
 *
 *     Mail::isMissing('/usr/sbin/nobody-has-this -t -i')  →  true
 *     Mail::isMissing(PHP_BINARY . ' -t -i')  →  ! function_exists('mail')
 *     Mail::isMissing('')  →  true
 */
return function (?string $program = null): bool {
    if (! function_exists('mail')) { return true; }
    if (DIRECTORY_SEPARATOR !== '/') { return false; } // On Windows, PHP hands e-mails to a server
    $program = (string) strtok(trim($program ?? (string) ini_get('sendmail_path')), ' ');
    // Where PHP may not look at programs, nothing can be said about them
    return $program === '' || ($program[0] === '/' && ! ini_get('open_basedir') && ! is_file($program));
};
