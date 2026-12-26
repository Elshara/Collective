<?php
namespace Collective;

/**
 * Reads all elements with a name in an XML file one after the other, however large the file is. Several names are possible.
 *
 *     $path = file_called('<?xml version="1.0"?><list xmlns:x="urn:x"><item><a>1</a><x:b>Fish &amp; chips</x:b></item><item><a>2</a></item></list>', 'x.xml')->path;
 *     $items = iterator_to_array(Xml::items($path, ['item']), false);
 *     [count($items), (string) $items[0]->a, (string) $items[0]->children('urn:x')->b]  →  [2, '1', 'Fish & chips']
 *     $bad = file_called("<list><item>A\x0B&nbsp;B</item><item>C</item></list>", 'bad.xml')->path;
 *     array_map('strval', iterator_to_array(Xml::items($bad, ['item']), false))  →  ["A\u{A0}B", 'C']
 */
return function (string $path, array $names): \Generator {
    Host::needs('xmlreader', 'dom', 'SimpleXML');
    // Signs that are not allowed in XML, and names that only HTML knows (&nbsp;), make readers stop, but many programs write them
    $wrong = '/[\x00-\x08\x0B\x0C\x0E-\x1F]|&(?!amp;|lt;|gt;|quot;|apos;)[A-Za-z][A-Za-z0-9]{1,30};/';
    $file = fopen($path, 'rb');
    $isClean = true;
    while ($isClean && ! feof($file)) { $isClean = ! preg_match($wrong, (string) fread($file, 1048576)); }
    if (! $isClean) {
        rewind($file);
        $to = fopen($path = tempnam(Files::temporaryDirectory(), 'out-'), 'wb');
        for ($rest = ''; ! feof($file) || $rest !== '';) {
            $text = $rest . (string) fread($file, 1048576);
            // Do not cut a name in two
            $cut = feof($file) ? false : strrpos(substr($text, -40), '&');
            $rest = $cut === false ? '' : substr($text, max(0, strlen($text) - 40) + $cut);
            fwrite($to, preg_replace_callback($wrong, static fn ($match) => $match[0][0] === '&' ? html_entity_decode($match[0], ENT_QUOTES | ENT_HTML5, 'UTF-8') : '', $rest === '' ? $text : substr($text, 0, -strlen($rest))));
        }
        fclose($to);
        register_shutdown_function(static function () use ($path) { @unlink($path); });
    }
    fclose($file);
    $before = libxml_use_internal_errors(true);
    $reader = new \XMLReader();
    $reader->open($path, null, 1 | LIBXML_NONET | LIBXML_PARSEHUGE | LIBXML_NOWARNING | LIBXML_NOERROR); // 1: go on after mistakes
    try {
        $goesOn = $reader->read();
        while ($goesOn) {
            if ($reader->nodeType === \XMLReader::ELEMENT && in_array($reader->localName, $names, true)) {
                $element = simplexml_import_dom($reader->expand(new \DOMDocument()));
                if ($element instanceof \SimpleXMLElement) { yield $element; } // an element counts as false when all that is in it has a prefix
                $goesOn = $reader->next();
            } else { $goesOn = $reader->read(); }
        }
    } finally {
        $reader->close();
        libxml_clear_errors();
        libxml_use_internal_errors($before);
    }
};
