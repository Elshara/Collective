<?php
namespace Collective;

/**
 * Fetches what is at an address: a feed, a calendar, or a page. If a page has a feed, that is taken instead. Returns where the
 * file is, and its name.
 *
 *     Http::$instead = fn ($url) => str_ends_with($url, '/feed') ? ['headers' => ['content-type' => 'application/rss+xml'], 'body' => '<rss/>'] : ['headers' => ['content-type' => 'text/html'], 'body' => '<html><head><link rel="alternate" type="application/rss+xml" href="/feed"></head></html>'];
 *     [$path, $name] = Import::fetch('blog.example');
 *     Http::$instead = null;
 *     [file_get_contents($path), $name]  →  ['<rss/>', 'feed.xml']
 */
return static function (string $address): array {
    $address = preg_replace('~^(feed|webcal)s?:(//)?(https?:/*)?~i', 'https://', trim($address));
    if (! preg_match('~^https?://~i', $address)) { $address = "https://$address"; }
    for ($n = 0; ; $n++) {
        $reply = Http::fetch($address, ['timeout' => 20, 'maxSize' => 50_000_000, 'headers' => ['Accept' => 'application/atom+xml, application/rss+xml, application/feed+json, text/calendar, application/json, text/html;q=0.8, */*;q=0.5']]);
        if ($reply['status'] !== 200 || $reply['body'] === '') { throw new Problem(t('Nothing could be read at {address}.', ['address' => $address]) . ($reply['error'] ? " ($reply[error])" : ($reply['status'] ? " ($reply[status])" : '')), 'web'); }
        $type = strtolower(trim(strtok((string) ($reply['headers']['content-type'] ?? ''), ';') ?: ''));
        $isPage = $type === 'text/html' || $type === 'application/xhtml+xml' || $type === '' && stripos(substr($reply['body'], 0, 500), '<html') !== false;
        if (! $isPage || $n) { break; }
        $feed = Xml::page($reply['body'])->evaluate("string((//link[contains(@rel, 'alternate') and (@type='application/rss+xml' or @type='application/atom+xml' or @type='application/feed+json')]/@href)[1])");
        if ($feed === '') { break; }
        $address = Http::resolve($feed, $reply['url'] ?: $address);
    }
    $path = tempnam(Files::temporaryDirectory(), 'open-');
    file_put_contents($path, $reply['body']);
    $name = trim(preg_replace('/[^\w.-]+/', '-', rawurldecode(basename((string) parse_url($address, PHP_URL_PATH)))), '-') ?: 'page';
    $ending = ['text/html' => 'html', 'application/xhtml+xml' => 'html', 'text/calendar' => 'ics', 'text/csv' => 'csv', 'text/markdown' => 'md', 'text/vcard' => 'vcf', 'application/json' => 'json', 'application/feed+json' => 'json'][$type] ?? (str_ends_with($type, 'xml') ? 'xml' : '');
    return [$path, $ending === '' || str_ends_with(strtolower($name), ".$ending") ? $name : "$name.$ending"];
};
