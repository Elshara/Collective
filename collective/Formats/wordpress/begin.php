<?php
namespace Collective;

/**
 * The beginning of a file for WordPress.
 *
 *     str_contains(Formats::get('wordpress')->begin(['title' => 'Roses']), '<wp:wxr_version>1.2</wp:wxr_version>')  →  true
 */
return function (array $about): string {
    $x = Format::named('xml');
    return '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<rss version="2.0" xmlns:excerpt="http://wordpress.org/export/1.2/excerpt/" xmlns:content="http://purl.org/rss/1.0/modules/content/" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:wp="http://wordpress.org/export/1.2/"><channel>'
        . $x('title', $about['title'] ?? '') . $x('link', $about['address'] ?? Request::origin()) . $x('description', $about['about'] ?? '') . $x('language', $about['language'] ?? 'en') . $x('wp:wxr_version', '1.2') . $x('wp:base_site_url', Request::origin()) . $x('wp:base_blog_url', Request::origin()) . "\n";
};
