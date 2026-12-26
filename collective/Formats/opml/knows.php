<?php
namespace Collective;

/**
 * Returns whether this is a list of feeds, as feed readers and podcast programs hand it out.
 *
 *     Formats::get('opml')->knows(file_called('<?xml version="1.0"?><opml version="2.0"><body/></opml>', 'feeds.opml'))  →  true
 */
return function (Archive $files): bool {
    if (count($files->names()) !== 1) { return false; }
    foreach ($files->parts($files->names()[0]) as $part) { return (bool) preg_match('/<opml[\s>]/i', substr($part, 0, 3000)); }
    return false;
};
