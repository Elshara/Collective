<?php
/**
 * The end of a file for WordPress.
 *
 *     Formats::get('wordpress')->end([])  →  "</channel></rss>\n"
 */
return static fn (array $about): string => "</channel></rss>\n";
