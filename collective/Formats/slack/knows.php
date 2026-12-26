<?php
namespace Collective;

/**
 * Returns whether this is an archive from Slack.
 *
 *     Formats::get('slack')->knows(archive(['channels.json' => '[]', 'users.json' => '[]', 'general/2019-05-01.json' => '[]']))  →  true
 */
return static fn (Archive $files): bool => $files->has('~(^|/)channels\.json$~') && $files->has('~(^|/)users\.json$~');
