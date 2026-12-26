<?php
namespace Collective;

/**
 * Finds a server that accepts an address with its password, by asking the likely ones in turn. Returns the settings for it.
 *
 *     $accepts = fn ($settings) => $settings['host'] === 'mail.garden.example' ? '' : 'No connection';
 *     Mail::find(['from' => 'ada@garden.example', 'password' => 'x'], [['mx.garden.example', 465, 'ssl'], ['mail.garden.example', 587, 'tls']], $accepts)['host']  →  'mail.garden.example'
 *     Mail::find(['from' => 'ada@garden.example', 'password' => 'x', 'host' => 'mail.garden.example'], null, $accepts)['port']  →  465
 *     Mail::find(['from' => 'ada@garden.example', 'password' => 'x'], [['a.example', 465, 'ssl']], $accepts)  →  throws
 */
return function (array $wanted, ?array $servers = null, ?\Closure $try = null): array {
    $try ??= static fn (array $settings) => Mail::try($settings);
    if (! empty($wanted['host'])) {
        $port = (int) ($wanted['port'] ?? 0);
        $ways = $port ? [[$port, $wanted['secure'] ?? ($port === 465 ? 'ssl' : 'tls')]] : [[465, 'ssl'], [587, 'tls']];
        $servers = array_map(static fn ($way) => [$wanted['host'], ...$way], $ways);
    }
    $servers ??= Mail::servers((string) $wanted['from']);
    $end = microtime(true) + 40;
    $refused = $silent = '';
    foreach ($servers as [$host, $port, $secure]) {
        $settings = ['host' => $host, 'port' => $port, 'secure' => $secure, 'user' => (string) (($wanted['user'] ?? '') ?: $wanted['from']), 'password' => (string) $wanted['password']];
        $problem = $try($settings);
        if ($problem === '') { return $settings; }
        if (str_contains($problem, 'did not accept')) { $refused = $refused ?: $host; } else { $silent = $silent ?: "$host: $problem"; }
        if (microtime(true) > $end) { break; }
    }
    if ($refused !== '') { throw new Problem(t('The mail server {server} does not accept this address with this password.', ['server' => $refused]) . (str_contains($refused, 'gmail') || str_contains($refused, 'office365') || str_contains($refused, 'mail.me') || str_contains($refused, 'yahoo') ? ' ' . t('With this provider, you have to make a separate “app password” in the settings of your e-mail account.') : ''), 'secret'); }
    throw new Problem(! empty($wanted['host']) ? t('This mail server cannot be reached: {reason}', ['reason' => $silent]) : t('No mail server has been found for this address. The panel of your host shows its name, next to the address. Please enter it under “More options”.'), 'host');
};
