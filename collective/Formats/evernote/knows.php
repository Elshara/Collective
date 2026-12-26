<?php
namespace Collective;

/**
 * Returns whether these are notes from Evernote.
 *
 *     Formats::get('evernote')->knows(file_called('<?xml version="1.0"?><en-export></en-export>', 'x.enex'))  →  true
 */
return static fn (Archive $files): bool => $files->has('/\.enex$/i');
