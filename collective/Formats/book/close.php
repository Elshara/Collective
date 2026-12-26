<?php
namespace Collective;

/** Adds the cover, the contents, the looks, and the list of everything that is in the book. */
return function (Export $export, array $about): void {
    $book = Formats::get('book');
    $safe = static fn (string $text) => htmlspecialchars($text, ENT_XML1 | ENT_COMPAT | ENT_SUBSTITUTE, 'UTF-8');
    $chapters = array_map(static fn ($line) => explode("\t", $line, 2), array_filter(explode("\n", $export->part('.chapters'))));
    $title = $about['title'];
    $writer = $about['person'] ? $about['person']->title : $about['network'];
    $language = str_replace('_', '-', $about['language']);
    $export->put('style.css', 'body{margin:0 4%;line-height:1.5}h1,h2,h3{line-height:1.25;text-align:left;page-break-after:avoid}img,svg{max-width:100%;height:auto}.when{color:#666;font-size:.9em}.answer{margin:1em 0 1em 1em;padding-left:1em;border-left:2px solid #999}figure{margin:1em 0}pre{white-space:pre-wrap}table{border-collapse:collapse}td,th{border:1px solid #999;padding:.2em .5em}.cover{text-align:center;margin-top:25%}.cover h1{text-align:center;font-size:2em}nav ol{list-style:none;padding:0}nav li{margin:.4em 0}');
    $export->put('cover.xhtml', $book->page($title, '<div class="cover"><h1>' . $safe($title) . '</h1><p>' . $safe($writer) . '</p><p class="when">' . $safe($about['network'] . ' · ' . $about['about']) . '</p></div>', $language));
    $export->put('contents.xhtml', $book->page(t('Contents'), '<nav epub:type="toc" id="toc"><h1>' . $safe(t('Contents')) . '</h1><ol>' . implode('', array_map(static fn ($one) => "<li><a href=\"chapter-$one[0].xhtml\">" . $safe($one[1]) . '</a></li>', $chapters)) . '</ol></nav>', $language));
    // Older readers look for the contents here
    $id = 'urn:uuid:' . preg_replace('/^(.{8})(.{4})(.{3})(.{3})(.{12}).*$/', '$1-$2-4$3-8$4-$5', md5($about['address'] . $export->id));
    $export->put('contents.ncx', '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<ncx xmlns="http://www.daisy.org/z3986/2005/ncx/" version="2005-1"><head><meta name="dtb:uid" content="' . $id . '"/><meta name="dtb:depth" content="1"/><meta name="dtb:totalPageCount" content="0"/><meta name="dtb:maxPageNumber" content="0"/></head><docTitle><text>' . $safe($title) . '</text></docTitle><navMap>'
        . implode('', array_map(static fn ($one) => "<navPoint id=\"n$one[0]\" playOrder=\"$one[0]\"><navLabel><text>" . $safe($one[1]) . "</text></navLabel><content src=\"chapter-$one[0].xhtml\"/></navPoint>", $chapters)) . '</navMap></ncx>');
    $files = '';
    foreach (array_values(array_filter($export->taken)) as $n => $name) { $files .= '<item id="f' . ($n + 1) . '" href="' . $safe(implode('/', array_map('rawurlencode', explode('/', $name)))) . '" media-type="' . (Files::TYPES[strtolower(pathinfo($name, PATHINFO_EXTENSION))] ?? 'application/octet-stream') . '"/>'; }
    $export->put('book.opf', '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<package xmlns="http://www.idpf.org/2007/opf" version="3.0" unique-identifier="id" xml:lang="' . $safe($language) . '"><metadata xmlns:dc="http://purl.org/dc/elements/1.1/"><dc:identifier id="id">' . $id . '</dc:identifier><dc:title>' . $safe($title) . '</dc:title><dc:language>' . $safe($language) . '</dc:language><dc:creator>' . $safe($writer) . '</dc:creator><dc:publisher>' . $safe($about['network']) . '</dc:publisher><dc:source>' . $safe($about['address']) . '</dc:source><dc:date>' . Time::iso($about['made']) . '</dc:date><meta property="dcterms:modified">' . gmdate('Y-m-d\TH:i:s\Z', $about['made']) . '</meta></metadata>'
        . '<manifest><item id="cover" href="cover.xhtml" media-type="application/xhtml+xml"/><item id="contents" href="contents.xhtml" media-type="application/xhtml+xml" properties="nav"/><item id="ncx" href="contents.ncx" media-type="application/x-dtbncx+xml"/><item id="style" href="style.css" media-type="text/css"/>' . implode('', array_map(static fn ($one) => "<item id=\"c$one[0]\" href=\"chapter-$one[0].xhtml\" media-type=\"application/xhtml+xml\"/>", $chapters)) . $files . '</manifest>'
        . '<spine toc="ncx"><itemref idref="cover"/><itemref idref="contents"/>' . implode('', array_map(static fn ($one) => "<itemref idref=\"c$one[0]\"/>", $chapters)) . '</spine></package>');
};
