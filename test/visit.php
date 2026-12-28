<?php
/**
 * Opens the pages of the network without a web server, as a browser would, and finds the links on them. For tests that go
 * through the whole network.
 */
namespace Collective;

/** Opens an address as a person. Returns [status, contents, where it leads to]. */
function visit(string $address, ?Person $person = null): array {
    $parts = parse_url($address) ?: ['path' => '/'];
    parse_str($parts['query'] ?? '', $_GET);
    $_POST = $_FILES = [];
    $_SERVER = ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $address, 'QUERY_STRING' => $parts['query'] ?? '', 'HTTP_ACCEPT' => 'text/html'] + $_SERVER;
    Person::current($person ?? Person::guest());
    $path = rawurldecode($parts['path'] ?? '/');
    $page = Page::find($path, $_GET) ?? new Page(Pages::get('any'), $path);
    Page::current($page);
    $level = ob_get_level();
    ob_start();
    try {
        if ($page->word->name === 'any' && (Person::current()->id || $page->isOpen())) { throw new Problem(t('This page does not exist.'), '', 404); }
        $content = Page::make($page);
    } catch (Problem $problem) {
        $content = Page::refuse($page, $problem);
    } finally {
        $written = ob_get_level() > $level ? ob_get_clean() : '';
        while (ob_get_level() > $level) { ob_end_clean(); }
    }
    $text = $content instanceof Html ? ($page->frame === 'bare' ? (string) $content : Page::frame($page, $content)) : (is_string($content) ? $content : ($content === null ? $written : json_encode($content)));
    return [$page->status, $page->goes === '' ? $text : '', $page->goes];
}

/** Returns whether something is a page for people, rather than a file or data. */
function is_page(string $text): bool { return str_starts_with($text, '<!DOCTYPE html>'); }

/** Returns the addresses inside of the network to which a page leads. */
function ways(string $text): array {
    preg_match_all('~<a\b[^>]*\shref="([^"]*)"~i', $text, $found);
    $ways = [];
    foreach ($found[1] as $address) {
        $address = html_entity_decode($address, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (str_starts_with($address, Request::origin() . '/')) { $address = substr($address, strlen(Request::origin())); }
        $address = strstr("$address#", '#', true);
        if ($address !== '' && $address[0] === '/' && ($address[1] ?? '') !== '/') { $ways[$address] = true; }
    }
    return array_map('strval', array_keys($ways));
}

/** Returns what kind of address this is, so that not every photo has to be opened: "/photos/19-roses" is "/photos/1". */
function kind_of_address(string $address): string {
    $parts = parse_url($address) ?: [];
    parse_str($parts['query'] ?? '', $query);
    foreach ($query as $name => &$value) { if (! in_array($name, ['tab', 'in', 'display', 'kind', 'action', 'what', 'format', 'group'], true)) { $value = ''; } }
    ksort($query);
    return preg_replace(['~/\d+[^/]*~', '~/@[^/]+~', '~/tag/[^/]+~'], ['/1', '/@', '/tag/1'], $parts['path'] ?? '/') . ($query ? '?' . http_build_query($query) : '');
}
