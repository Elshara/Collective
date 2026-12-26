<?php
namespace Collective;

/**
 * Returns what is inside of an element as HTML.
 *
 *     $page = Xml::page('<div><p>A <b>B</b></p></div>');
 *     Xml::inner($page->query('//div')->item(0))  →  '<p>A <b>B</b></p>'
 *     Xml::inner(null)  →  ''
 */
return function (?\DOMNode $node): string {
    $html = '';
    foreach ($node?->childNodes ?? [] as $child) { $html .= $node->ownerDocument->saveHTML($child); }
    return trim($html);
};
