<?php
namespace Collective;

/**
 * Signs in at a mail server and leaves again. Returns what is wrong, or ''.
 *
 *     Mail::try(['host' => 'nowhere.invalid', 'port' => 465, 'secure' => 'ssl', 'user' => 'x', 'password' => 'x'])  →  'There is no such server'
 */
return function (array $settings): string {
    $host = (string) $settings['host'];
    if (! filter_var($host, FILTER_VALIDATE_IP) && gethostbyname("$host.") === "$host." && gethostbyname($host) === $host && $host !== 'localhost') { return 'There is no such server'; }
    try { (new \Collective_Smtp($settings + ['timeout' => 5]))->quit(); return ''; }
    catch (\Throwable $e) { return $e->getMessage(); }
};
