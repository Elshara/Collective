<?php
namespace Collective;

/**
 * Makes what is in the head of a page: styles, scripts, and all that search engines and other networks read.
 *
 *     $page = Page::find(make('photo', ['title' => 'Our garden', 'text' => '<p>In spring</p>'])->url()); Page::make($page);
 *     $head = (string) Html::join(Page::head($page, Look::of($page)));
 *     str_contains($head, '<meta property="og:title" content="Our garden">')  →  true
 *     str_contains($head, '<meta name="description" content="In spring">')  →  true
 *     str_contains($head, '"@type":"ImageObject"')  →  true
 */
return function (Page $page, array $look): array {
    $network = (string) Setting::get('name');
    $description = Text::excerpt(htmlspecialchars($page->description ?: $page->about ?: (string) Setting::get('description'), ENT_NOQUOTES), 200);
    $origin = Request::origin();
    $address = $page->address !== '' ? $page->address : $page->path;
    $address = str_starts_with($address, '/') ? $origin . $address : $address;
    $picture = $page->picture ?: (string) Setting::get('picture');
    $isIndexed = $page->isIndexed && $page->status === 200 && ! Network::isClosed();
    $type = $page->idea ? ($page->idea->kind === 'person' ? 'profile' : ($page->idea->word()->is('article') ? 'article' : 'website')) : 'website';
    $meta = static fn (string $name, ?string $content) => $content === null || $content === '' ? null : Html::meta([preg_match('/^(og|article|video):/', $name) ? 'property' : 'name' => $name, 'content' => $content]);
    $film = $page->idea && ! $page->rest && $page->idea->word()->is('video') ? array_values(array_filter($page->idea->files(), static fn ($file) => str_starts_with($file['type'], 'video/')))[0] ?? null : null;
    $embed = $film || ! $page->idea || $page->rest || ! $page->idea->word()->is('video') ? null : $page->idea->player();
    if ($film || $embed) { $type = 'video.other'; }
    $facts = $page->facts;
    if ($page->trail) { $facts[] = ['@type' => 'BreadcrumbList', 'itemListElement' => array_map(static fn ($n, $link, $title) => ['@type' => 'ListItem', 'position' => $n + 1, 'name' => (string) (((array) $title)[0]), 'item' => $origin . $link], range(0, count($page->trail) - 1), array_keys($page->trail), $page->trail)]; }
    return [
        Html::meta(['charset' => 'utf-8']), Html::meta(['name' => 'viewport', 'content' => 'width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content']),
        Html::title($page->title !== '' && $page->title !== $network ? "$page->title · $network" : $network),
        $meta('description', $description), $meta('robots', $isIndexed ? 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1' : 'noindex'),
        $isIndexed ? Html::link(['rel' => 'canonical', 'href' => $address]) : null,
        $meta('og:site_name', $network), $meta('og:type', $type), $meta('og:title', $page->title ?: $network), $meta('og:description', $description), $meta('og:url', $address), $meta('og:locale', strtr(Text::language(), '-', '_')),
        $picture !== '' ? $meta('og:image', str_starts_with($picture, '/') ? $origin . $picture . (str_contains($picture, '?') || str_ends_with($picture, '.svg') ? '' : '?width=1200') : $picture) : null,
        $film ? [$meta('og:video', $film['url']), $meta('og:video:type', $film['type']), $film['width'] ? [$meta('og:video:width', (string) $film['width']), $meta('og:video:height', (string) $film['height'])] : null, $film['duration'] ? $meta('video:duration', (string) $film['duration']) : null] : null,
        $embed ? [$meta('og:video', $embed->source), $meta('og:video:type', 'text/html'), $meta('og:video:width', (string) $embed->width), $meta('og:video:height', (string) $embed->height)] : null,
        $page->idea && $type === 'article' ? [$meta('article:published_time', Time::iso($page->idea->published)), $meta('article:modified_time', Time::iso(max($page->idea->changed, $page->idea->published)))] : null,
        $meta('twitter:card', $picture !== '' ? 'summary_large_image' : 'summary'),
        array_map(static fn ($link, $title) => Html::link(['rel' => 'alternate', 'type' => 'application/atom+xml', 'title' => $title, 'href' => $link]), array_keys($page->feeds), $page->feeds),
        // The same in other forms: for programs, for AI assistants, for websites that want to show it
        $page->word->inner && $page->idea && $page->idea->id && ! $page->rest && $page->idea->audience === 'everyone' ? [Html::link(['rel' => 'alternate', 'type' => 'text/markdown', 'href' => $page->idea->url() . '.md']), Html::link(['rel' => 'alternate', 'type' => 'application/json+oembed', 'title' => $page->title, 'href' => '/oembed?url=' . rawurlencode($page->idea->url(true))])] : null,
        $page->path === '/' && preg_match_all('/<meta\s+(?:name|property)="([\w:.-]+)"\s+content="([^"<>]+)"/', (string) Setting::get('verification'), $codes, PREG_SET_ORDER) ? array_map(static fn ($code) => Html::meta(['name' => $code[1], 'content' => html_entity_decode($code[2], ENT_QUOTES)]), $codes) : null,
        $page->idea && $page->idea->id && Setting::get('federation') ? Html::link(['rel' => 'alternate', 'type' => 'application/activity+json', 'href' => $page->idea->url(true)]) : null,
        Html::link(['rel' => 'manifest', 'href' => '/manifest']), (string) Setting::get('icon') === '' ? Html::link(['rel' => 'icon', 'type' => 'image/svg+xml', 'href' => '/icon.svg']) : null, Html::link(['rel' => 'icon', 'type' => 'image/png', 'sizes' => '64x64', 'href' => '/icon']), Html::link(['rel' => 'apple-touch-icon', 'href' => '/icon?size=180']),
        Person::current()->id || Page::find('/search')->isOpen() ? Html::link(['rel' => 'search', 'type' => 'application/opensearchdescription+xml', 'title' => $network, 'href' => '/opensearch']) : null,
        Html::meta(['name' => 'theme-color', 'content' => $look['accent']]),
        array_map(static fn ($name) => Html::link(['rel' => 'stylesheet', 'href' => Look::file("$name.css")]), ['base', 'frame', 'ideas', 'prose', 'view', 'forms', 'parts', 'inside', 'wizard']),
        Html::style(Html::raw(Look::variables($look))),
        Html::script(['type' => 'module', 'src' => Look::file('start.js')]),
        array_map(static fn ($one) => Html::script(['type' => 'application/ld+json'], Html::raw(json_encode(['@context' => 'https://schema.org'] + $one, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE))), $facts),
    ];
};
