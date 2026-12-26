<?php
namespace Collective;

/**
 * Returns whether this is a file with the bookmarks of a browser, or the export of Pocket.
 *
 *     $knows = Formats::get('bookmarks')->part('knows');
 *     [$knows(file_called("<!DOCTYPE NETSCAPE-Bookmark-file-1>\n<H1>Bookmarks</H1>", 'b.html')), $knows(file_called('<!DOCTYPE html><title>x</title>', 'b.html'))]  →  [true, false]
 */
return function (Archive $files): bool {
    if (count($files->names()) !== 1) { return false; }
    foreach ($files->parts($files->names()[0]) as $part) { $part = substr($part, 0, 3000); return stripos($part, 'NETSCAPE-Bookmark-file') !== false || str_contains($part, '<title>Pocket Export</title>'); }
    return false;
};
