<?php
namespace Collective;

/**
 * Finds out what a web page is about: its title, text, author, date, tags and picture. It looks at what the page says about
 * itself (microformats, Open Graph, usual elements).
 *
 *     $html = '<html><head><title>Roses | Blog</title><meta property="og:image" content="/a.jpg"><meta name="description" content="Red ones"></head><body><nav>Menu</nav><article class="h-entry"><h1 class="p-name">Roses</h1><a class="p-author h-card" href="https://x.example/ada">Ada</a><time class="dt-published" datetime="2019-05-01T10:00:00Z">May</time><div class="e-content"><p>Text</p></div><a class="p-category">garden</a></article></body></html>';
 *     Xml::entry(Xml::page($html))  →  ['title' => 'Roses', 'text' => '<p>Text</p>', 'summary' => 'Red ones', 'published' => 1556704800, 'person' => ['title' => 'Ada', 'url' => 'https://x.example/ada'], 'tags' => ['garden'], 'cover' => '/a.jpg', 'url' => '', 'language' => '']
 *     Xml::entry(Xml::page('<html lang="de"><head><title>Hallo</title></head><body><h1>Hallo</h1><p>Eins</p></body></html>'))  →  ['title' => 'Hallo', 'text' => '<p>Eins</p>', 'summary' => '', 'published' => null, 'person' => [], 'tags' => [], 'cover' => '', 'url' => '', 'language' => 'de']
 */
return function (\DOMXPath $page): array {
    $of = static fn (string $class): string => "contains(concat(' ', normalize-space(@class), ' '), ' $class ')";
    $text = static fn (string $query): string => trim((string) $page->evaluate("string($query)"));
    $meta = static fn (string ...$names): string => array_reduce($names, static fn ($found, $name) => $found !== '' ? $found : $text("//meta[@property='$name' or @name='$name']/@content"), '');
    $entry = $page->query('//*[' . $of('h-entry') . ']')->item(0);
    $in = $entry ? '//*[' . $of('h-entry') . ']' : '';
    $title = ($entry ? $text("({$in}//*[" . $of('p-name') . '])[1]') : '') ?: ($meta('og:title', 'twitter:title') ?: ($text('(//article//h1)[1]') ?: ($text('(//h1)[1]') ?: $text('//title'))));
    $body = $page->query("({$in}//*[" . $of('e-content') . '])[1]')->item(0) ?? $page->query("//*[@itemprop='articleBody']")->item(0) ?? $page->query('//article')->item(0) ?? $page->query('//main')->item(0) ?? $page->query('//body')->item(0);
    if ($body) {
        // What belongs to the page and not to the text, and the title once more
        foreach (iterator_to_array($page->query('.//nav | .//script | .//style | .//form | .//footer | .//aside | .//link | .//meta', $body), false) as $node) { $node->parentNode?->removeChild($node); }
        $head = $page->query('.//h1', $body)->item(0);
        if ($head && trim($head->textContent) === $title) { $head->parentNode->removeChild($head); }
    }
    $author = $page->query("({$in}//*[" . $of('p-author') . '])[1]')->item(0);
    $name = $author ? trim($author->textContent) : $meta('author', 'article:author');
    $date = $text("({$in}//*[" . $of('dt-published') . '])[1]/@datetime') ?: ($meta('article:published_time', 'date', 'DC.date') ?: $text('(//article//time/@datetime)[1]'));
    $tags = [];
    foreach ($page->query("{$in}//*[" . $of('p-category') . "] | //meta[@property='article:tag']/@content") as $tag) { $tags[] = trim($tag->textContent, " \n\t#"); }
    if (! $tags && ($words = $meta('keywords')) !== '') { $tags = array_map('trim', explode(',', $words)); }
    $url = $text("({$in}//*[" . $of('u-url') . '])[1]/@href') ?: ($text("//a[" . $of('p-canonical') . ']/@href') ?: ($text("//link[@rel='canonical']/@href") ?: $meta('og:url')));
    return ['title' => preg_replace('/\s+/u', ' ', $title), 'text' => Xml::inner($body), 'summary' => $text("({$in}//*[" . $of('p-summary') . '])[1]') ?: $meta('description', 'og:description'), 'published' => $date === '' ? null : (strtotime($date) ?: null),
        'person' => $name === '' ? [] : array_filter(['title' => $name, 'url' => $author instanceof \DOMElement ? $author->getAttribute('href') : '']), 'tags' => array_values(array_unique(array_filter($tags))), 'cover' => $meta('og:image', 'twitter:image'), 'url' => $url, 'language' => $text('/html/@lang')];
};
