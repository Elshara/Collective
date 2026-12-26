<?php
namespace Collective;

/**
 * Returns whether this is an archive from Mastodon or one of its relatives.
 *
 *     Formats::get('mastodon')->knows(archive(['outbox.json' => '{}', 'actor.json' => '{}']))  →  true
 *     Formats::get('mastodon')->knows(archive(['a.json' => '{}']))  →  false
 */
return static fn (Archive $files): bool => $files->has('~(^|/)outbox\.json$~');
