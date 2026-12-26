<?php
namespace Collective;

/**
 * Writes an element of XML. Texts are escaped; a list holds parts that are XML already; null makes an empty element, and an
 * empty text or list makes nothing.
 *
 *     Format::xml('title', 'Fish & chips', ['type' => 'text', 'lang' => null])  →  '<title type="text">Fish &amp; chips</title>'
 *     Format::xml('link', null, ['href' => '/a?b&c'])  →  '<link href="/a?b&amp;c"/>'
 *     Format::xml('author', [Format::xml('name', 'Ada'), null])  →  '<author><name>Ada</name></author>'
 *     Format::xml('summary', '')  →  ''
 *     Format::xml('a', "one\x08two")  →  '<a>onetwo</a>'
 */
return function (string $name, string|int|float|array|null $contents = null, array $attributes = []): string {
    if ($contents === '' || $contents === []) { return ''; }
    $escape = static fn ($text) => htmlspecialchars(preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', mb_scrub((string) $text, 'UTF-8')) ?? '', ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8');
    $xml = "<$name";
    foreach ($attributes as $key => $value) { if ($value !== null && $value !== false) { $xml .= " $key=\"" . $escape($value) . '"'; } }
    if ($contents === null) { return "$xml/>"; }
    $inside = is_array($contents) ? implode('', $contents) : $escape($contents);
    return $inside === '' ? '' : "$xml>$inside</$name>";
};
