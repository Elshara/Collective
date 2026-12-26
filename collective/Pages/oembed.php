<?php
namespace Collective;

/**
 * Tells other websites and programs (WordPress, Discourse, Notion …) how to embed something from here: /oembed?url=…, as in
 * oembed.com. Whoever pastes an address there sees the thing itself.
 */
return ['title' => 'Embedding', 'isData' => true, 'keep' => 3600, 'show' => static function (Page $page): array|string {
    $url = (string) (is_string($page->query['url'] ?? null) ? $page->query['url'] : '');
    $isOwn = $url === Request::origin() || str_starts_with($url, Request::origin() . '/');
    $of = $isOwn ? Page::find(rawurldecode((string) (parse_url($url, PHP_URL_PATH) ?? '/'))) : null;
    Person::current(Person::guest());
    if (! $of || $of->thing && ! $of->thing->id) { throw new Problem(t('This page does not exist.'), 'url', 404); }
    $of->allow();
    $thing = $of->thing;
    $view = $thing ? null : $of->view();
    if (! $thing && ! $view) { throw new Problem(t('This page does not exist.'), 'url', 404); }
    $origin = Request::origin();
    $width = min(720, max(200, (int) ($page->query['maxwidth'] ?? 600)));
    $height = min(2000, max(150, (int) ($page->query['maxheight'] ?? ($thing ? ($thing->picture !== '' ? 640 : 360) : 720))));
    $title = $thing ? $thing->headline() : (string) ($view->facts['title'] ?? '');
    $address = $thing ? $thing->url(true) : $origin . $of->path;
    $picture = $thing && $thing->picture !== '' ? $thing->picture : '';
    $facts = array_filter(['type' => 'rich', 'version' => '1.0', 'title' => $title, 'author_name' => $thing && $thing->kind !== 'person' ? $thing->author()->title : null, 'author_url' => $thing && $thing->kind !== 'person' && $thing->author()->id ? $thing->author()->url(true) : null, 'provider_name' => (string) Setting::get('name'), 'provider_url' => "$origin/", 'cache_age' => 3600,
        'thumbnail_url' => $picture === '' ? null : (str_starts_with($picture, '/') ? $origin . File::resized($picture, 480, '4:3') : $picture), 'thumbnail_width' => $picture === '' ? null : 480, 'thumbnail_height' => $picture === '' ? null : 360,
        'width' => $width, 'height' => $height, 'html' => (string) Page::embedding($address, $title, $width, $height)], static fn ($value) => $value !== null);
    if (($page->query['format'] ?? 'json') !== 'xml') { return $facts; }
    $page->type = 'text/xml; charset=utf-8';
    return '<?xml version="1.0" encoding="utf-8" standalone="yes"?>' . "\n" . Format::xml('oembed', array_map(static fn ($name, $value) => Format::xml($name, (string) $value), array_keys($facts), $facts));
}];
