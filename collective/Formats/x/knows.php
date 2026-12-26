<?php
namespace Collective;

/**
 * Returns whether this is an archive from X, formerly Twitter.
 *
 *     Formats::get('x')->knows(archive(['data/tweets.js' => 'window.YTD.tweets.part0 = []']))  →  true
 */
return static fn (Archive $files): bool => $files->has('~(^|/)(tweets?|tweets?-part\d+)\.js$~') || $files->has('~(^|/)data/js/tweets/\d{4}_\d{2}\.js$~');
