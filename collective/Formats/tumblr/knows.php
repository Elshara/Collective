<?php
namespace Collective;

/**
 * Returns whether this is a backup from Tumblr.
 *
 *     $knows = Formats::get('tumblr')->part('knows');
 *     [$knows(archive(['posts/html/165436345.html' => '', 'media/165436345.jpg' => ''])), $knows(archive(['posts/posts.zip' => '', 'media/1.jpg' => '']))]  →  [true, true]
 */
return static fn (Archive $files): bool => $files->has('~(^|/)posts/html/\d+\.html$~') || $files->has('~(^|/)posts/posts\.zip$~') || $files->has('~(^|/)posts\.zip$~') && $files->has('~(^|/)media/~');
