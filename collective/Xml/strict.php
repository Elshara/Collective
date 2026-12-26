<?php
namespace Collective;

/**
 * Writes HTML so that strict programs can read it as well (XHTML): everything is closed, and only what a book may have stays.
 *
 *     Xml::strict('<p>A<br>B &amp; <img src="a.png" alt="x"></p><script>1</script>')  →  '<p>A<br/>B &amp; <img src="a.png" alt="x"/></p>'
 *     Xml::strict('Just <b>text')  →  'Just <b>text</b>'
 */
return static function (string $html): string {
    if (trim($html) === '') { return ''; }
    $page = Xml::page("<div>$html</div>");
    foreach (iterator_to_array($page->query('//script|//style|//form|//input|//button|//select|//textarea|//object|//template|//noscript|//comment()')) as $node) { $node->parentNode->removeChild($node); }
    foreach ($page->query('//@*') as $attribute) {
        // Names that XML does not know, and those that only a browser understands
        if (! preg_match('/^(href|src|alt|title|id|class|lang|dir|width|height|colspan|rowspan|scope|start|reversed|type|cite|datetime|controls|poster|style|open|value|role|aria-[a-z]+)$/', $attribute->nodeName)) { $attribute->ownerElement->removeAttributeNode($attribute); }
    }
    $seen = [];
    foreach ($page->query('//@id') as $attribute) { // each may be there only once, and must begin with a letter
        $id = preg_match('/^[A-Za-z_][\w.-]*$/', $attribute->value) ? $attribute->value : 'x' . preg_replace('/[^\w.-]/', '-', $attribute->value);
        if (isset($seen[$id])) { $attribute->ownerElement->removeAttribute('id'); continue; }
        $seen[$id] = true; $attribute->value = $id;
    }
    $text = '';
    $body = $page->query('//body/div')->item(0);
    foreach ($body ? $body->childNodes : [] as $node) { $text .= $body->ownerDocument->saveXML($node); }
    return $text;
};
