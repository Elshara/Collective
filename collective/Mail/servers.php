<?php
namespace Collective;

/**
 * Returns the servers through which an address could send e-mail, the most likely ones first: [server, port, how it is
 * secured]. What a domain says about its e-mail (its MX and SRV records) tells who looks after it.
 *
 *     Mail::servers('ada@gmail.com', fn () => [])[0]  →  ['smtp.gmail.com', 465, 'ssl']
 *     $hostinger = fn ($name, $type) => $type === 'MX' ? ['mx1.hostinger.com'] : [];
 *     Mail::servers('ada@garden.example', $hostinger)[0]  →  ['smtp.hostinger.com', 465, 'ssl']
 *     $own = fn ($name, $type) => ['MX' => ['mx.garden.example'], 'SRV' => ['mail.garden.example:587']][$name === '_submission._tcp.garden.example' || $type === 'MX' ? $type : ''] ?? [];
 *     Mail::servers('ada@garden.example', $own)[0]  →  ['mail.garden.example', 587, 'tls']
 *     in_array(['mx.garden.example', 465, 'ssl'], Mail::servers('ada@garden.example', $own), true)  →  true
 *     array_slice(Mail::servers('ada@garden.example', $own), -2)  →  [['localhost', 465, 'ssl'], ['localhost', 587, 'tls']]
 */
return function (string $address, ?\Closure $records = null): array {
    $domain = strtolower(substr((string) strrchr($address, '@'), 1));
    $records ??= static function (string $name, string $type): array {
        $found = function_exists('dns_get_record') ? (@dns_get_record($name, $type === 'MX' ? DNS_MX : DNS_SRV) ?: []) : [];
        usort($found, static fn ($a, $b) => ($a['pri'] ?? 0) <=> ($b['pri'] ?? 0));
        return array_values(array_filter(array_map(static fn ($one) => strtolower((string) ($one['target'] ?? '')) . ($type === 'SRV' && ! empty($one['target']) ? ':' . ($one['port'] ?? '') : ''), $found)));
    };
    // Those who look after the e-mail of many domains, by the end of the name of the server that receives it
    $known = ['google.com' => 'smtp.gmail.com', 'googlemail.com' => 'smtp.gmail.com', 'gmail.com' => 'smtp.gmail.com', 'outlook.com' => 'smtp.office365.com', 'hotmail.com' => 'smtp.office365.com', 'live.com' => 'smtp.office365.com', 'yahoodns.net' => 'smtp.mail.yahoo.com', 'icloud.com' => 'smtp.mail.me.com', 'me.com' => 'smtp.mail.me.com',
        'hostinger.com' => 'smtp.hostinger.com', 'titan.email' => 'smtp.titan.email', 'privateemail.com' => 'mail.privateemail.com', 'secureserver.net' => 'smtpout.secureserver.net', 'ionos.com' => 'smtp.ionos.com', 'ionos.de' => 'smtp.ionos.de', 'ionos.co.uk' => 'smtp.ionos.co.uk', 'kundenserver.de' => 'smtp.ionos.de',
        'zoho.com' => 'smtp.zoho.com', 'zoho.eu' => 'smtp.zoho.eu', 'messagingengine.com' => 'smtp.fastmail.com', 'ovh.net' => 'ssl0.ovh.net', 'gandi.net' => 'mail.gandi.net', 'infomaniak.ch' => 'mail.infomaniak.com', 'gmx.net' => 'mail.gmx.net', 'web.de' => 'smtp.web.de', 'rzone.de' => 'smtp.strato.de', 'yandex.net' => 'smtp.yandex.com', 'mailbox.org' => 'smtp.mailbox.org'];
    $receivers = $records($domain, 'MX');
    $servers = [];
    foreach (array_merge([$domain], $receivers) as $name) { foreach ($known as $end => $server) { if ($name === $end || str_ends_with($name, ".$end")) { $servers[] = $server; } } }
    $list = [];
    foreach (['_submissions._tcp.' => 'ssl', '_submission._tcp.' => 'tls'] as $service => $secure) { foreach ($records($service . $domain, 'SRV') as $found) { [$name, $port] = explode(':', $found) + ['', '']; if ($name !== '') { $list[] = [$name, (int) $port, $secure]; } } }
    foreach (array_unique(array_merge($servers, $receivers, ["mail.$domain", "smtp.$domain", $domain, 'localhost'])) as $server) { array_push($list, [$server, 465, 'ssl'], [$server, 587, 'tls']); }
    return array_values(array_unique($list, SORT_REGULAR));
};
