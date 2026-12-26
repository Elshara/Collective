<?php
namespace Collective;

/** What phones and computers need to install the network as an app: names, colours, icons, quick ways, and how to share something into it. */
return ['title' => 'App', 'isData' => true, 'open' => true, 'keep' => 3600, 'type' => 'application/manifest+json; charset=utf-8', 'show' => static function (Page $page): array {
    $name = (string) Setting::get('name');
    $look = Look::of();
    $short = mb_strlen($name) <= 14 ? $name : (string) preg_replace('/^(.{4,13})(?:\s.*|$)/u', '$1', $name);
    $way = static fn (string $title, string $address) => ['name' => $title, 'url' => $address, 'icons' => [['src' => '/icon?size=96', 'sizes' => '96x96', 'type' => 'image/png']]];
    $kinds = Kind::used();
    return array_filter(['id' => '/', 'name' => $name, 'short_name' => mb_strlen($short) <= 14 ? $short : mb_substr($name, 0, 12), 'description' => (string) Setting::get('description'), 'lang' => Text::language(), 'start_url' => '/', 'scope' => '/', 'display' => 'standalone', 'display_override' => ['standalone', 'minimal-ui'], 'theme_color' => (string) $look['accent'], 'background_color' => $look['tone'] === 'dark' ? '#16181a' : '#ffffff', 'categories' => ['social', 'lifestyle'],
        'icons' => array_values(array_filter([['src' => '/icon?size=192', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'], ['src' => '/icon?size=512', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'], ['src' => '/icon?size=512&whole=1', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'], (string) Setting::get('icon') === '' ? ['src' => '/icon.svg', 'sizes' => 'any', 'type' => 'image/svg+xml', 'purpose' => 'any'] : null])),
        'shortcuts' => [$way(t('New'), '/do/publish'), $way(t('Messages'), '/messages'), $way(t('Notices'), '/notices'), $way(t('Search'), '/search')],
        'share_target' => ['action' => '/take', 'method' => 'POST', 'enctype' => 'multipart/form-data', 'params' => ['title' => 'title', 'text' => 'text', 'url' => 'url', 'files' => [['name' => 'files', 'accept' => ['image/*', 'video/*', 'audio/*', 'application/pdf', 'text/plain']]]]],
        'launch_handler' => ['client_mode' => ['navigate-existing', 'auto']], 'prefer_related_applications' => false]);
}];
