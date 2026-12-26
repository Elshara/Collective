<?php
namespace Collective;

/**
 * Returns whether this is a feed (RSS, also the old form with RDF).
 *
 *     $knows = Formats::get('rss')->part('knows');
 *     [$knows(file_called('<?xml version="1.0"?><rss version="2.0"><channel/></rss>', 'feed')), $knows(file_called('<html><body>rss</body></html>', 'a.html'))]  →  [true, false]
 */
return function (Archive $files): bool {
    if (count($files->names()) !== 1) { return false; }
    foreach ($files->parts($files->names()[0]) as $part) { return (bool) preg_match('/<(rss|rdf:RDF)[\s>]/i', substr($part, 0, 3000)) && ! str_contains(substr($part, 0, 20000), '://wordpress.org/export/'); }
    return false;
};
