<?php
namespace Collective;

/**
 * Opens a web page or a piece of HTML for searching in it.
 *
 *     $page = Xml::page('<h1 class="big">Größe</h1><p>A<br>B');
 *     [$page->evaluate('string(//h1)'), $page->query('//p/br')->length]  →  ['Größe', 1]
 */
return function (string $html): \DOMXPath {
    Host::needs('dom');
    $document = new \DOMDocument();
    $before = libxml_use_internal_errors(true);
    $document->loadHTML('<?xml encoding="utf-8"?>' . ($html === '' ? ' ' : $html), LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR);
    libxml_clear_errors();
    libxml_use_internal_errors($before);
    return new \DOMXPath($document);
};
