<?php
namespace Collective;

/**
 * Writes the request with which a program does the same, as a command that can be tried in every terminal. Without a key, a
 * word stands where it belongs.
 *
 *     Api::request('/photos?sort=best')  →  "curl 'https://network.example/api/photos?sort=best' -H 'Authorization: Bearer YOUR-KEY'"
 *     Api::request('/do/edit', ['about' => 17, 'title' => "It's red"])  →  "curl 'https://network.example/api/do/edit' -H 'Authorization: Bearer YOUR-KEY' -H 'Content-Type: application/json' -d '{\"about\":17,\"title\":\"It'\\''s red\"}'"
 */
return function (string $path, array $values = [], string $key = 'YOUR-KEY'): string {
    $quote = static fn (string $text) => "'" . str_replace("'", "'\\''", $text) . "'";
    return 'curl ' . $quote(Request::origin() . "/api$path") . ' -H ' . $quote("Authorization: Bearer $key") . ($values || str_starts_with($path, '/do/') ? " -H 'Content-Type: application/json' -d " . $quote(json_encode((object) $values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)) : '');
};
