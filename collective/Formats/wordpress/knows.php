<?php
namespace Collective;

/**
 * Returns whether this is a file from WordPress.
 *
 *     Formats::get('wordpress')->knows(file_called('<?xml version="1.0"?><rss xmlns:wp="http://wordpress.org/export/1.2/"><channel/></rss>', 'site.xml'))  →  true
 *     Formats::get('wordpress')->knows(file_called('<?xml version="1.0"?><rss><channel/></rss>', 'site.xml'))  →  false
 */
return function (Archive $files): bool {
    foreach (array_slice($files->names('/\.xml$/i'), 0, 5) as $name) { foreach ($files->parts($name) as $part) { if (str_contains(substr($part, 0, 20000), '://wordpress.org/export/')) { return true; } break; } }
    return false;
};
