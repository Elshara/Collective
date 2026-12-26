<?php
namespace Collective;

/**
 * Lists all public pages for search engines. The address without parameters lists the parts; each part holds the things of
 * one kind whose numbers lie in the same 5000, so that a small server can make it quickly and it hardly ever changes.
 */
return ['title' => 'Sitemap', 'at' => 'sitemap.xml', 'isData' => true, 'open' => true, 'starts' => false, 'keep' => 3600, 'type' => 'application/xml; charset=utf-8', 'show' => static function (Page $page): string {
    if (Setting::get('privacy') === 'members') { throw new Problem(t('Only members can see this network.'), '', 404); }
    Person::current(Person::guest());
    $kind = (string) (is_string($page->query['kind'] ?? null) ? $page->query['kind'] : '');
    $part = max(0, (int) ($page->query['part'] ?? 0));
    if ($kind !== '' && ! in_array($kind, ['ways', ...Network::findable()], true)) { throw new Problem(t('This page does not exist.'), '', 404); }
    return Cache::of("sitemap-$kind-$part", 3600, static fn () => $kind === '' ? Network::sitemap() : ($kind === 'ways' ? Network::sitemapWays() : Network::sitemapPart($kind, $part)));
}];
