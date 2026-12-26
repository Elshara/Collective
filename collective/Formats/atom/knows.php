<?php
namespace Collective;

/**
 * Returns whether this is a feed in the form of Atom, also a copy of a blog at Blogger.
 *
 *     Formats::get('atom')->knows(file_called("<?xml version='1.0'?><feed xmlns='http://www.w3.org/2005/Atom'></feed>", 'blog.xml'))  →  true
 */
return function (Archive $files): bool {
    $names = $files->names('/\.(atom|xml)$/i') ?: (count($files->names()) === 1 ? $files->names() : []);
    foreach (array_slice($names, 0, 5) as $name) { foreach ($files->parts($name) as $part) { if (preg_match('/<(\w+:)?feed\b[^>]*www\.w3\.org\/2005\/Atom/i', substr($part, 0, 5000))) { return true; } break; } }
    return false;
};
