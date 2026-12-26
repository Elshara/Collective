<?php
namespace Collective;

/**
 * Returns whether this is a JSON feed.
 *
 *     Formats::get('json_feed')->knows(file_called('{"version": "https://jsonfeed.org/version/1.1", "items": []}', 'feed.json'))  →  true
 */
return function (Archive $files): bool {
    if (count($files->names()) !== 1) { return false; }
    foreach ($files->parts($files->names()[0]) as $part) { return (bool) preg_match('~"version"\s*:\s*"https?:\\\\?/\\\\?/jsonfeed\.org~', substr($part, 0, 5000)); }
    return false;
};
