<?php
namespace Collective;

/** Reports new and changed pages to the search engines that take part in IndexNow; one of them passes it on to the others. */
return ['title' => 'Tells search engines about new pages', 'do' => static function (array $data): void {
    $paths = (array) json_decode((string) \Collective_Settings::get('indexnow.waiting'), true);
    \Collective_Settings::set('indexnow.waiting', null);
    if (! $paths || ! Setting::get('indexnow') || Setting::get('privacy') === 'members' || ! Network::isPublic()) { return; }
    Http::fetch((string) ($data['to'] ?? 'https://api.indexnow.org/indexnow'), ['method' => 'POST', 'timeout' => 10, 'headers' => ['Content-Type' => 'application/json; charset=utf-8'],
        'body' => json_encode(['host' => Request::host(), 'key' => Network::indexKey(), 'keyLocation' => Request::origin() . '/indexnow.txt', 'urlList' => array_map(static fn ($path) => Request::origin() . $path, $paths)], JSON_UNESCAPED_SLASHES)]);
}];
