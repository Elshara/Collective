<?php
namespace Collective;

/**
 * Returns the titles of what has changed, the newest first, from the list of changes that comes with the program.
 *
 *     $path = Files::temporaryDirectory() . '/changes.md'; file_put_contents($path, "# What has changed\n\n## Today\n\n* **Roses can\n  climb.** They like it.\n* **Slugs are gone.** At last.\n");
 *     Version::news($path)  →  ['Roses can climb.', 'Slugs are gone.']
 *     count(Version::news()) > 20  →  true
 */
return function (?string $path = null): array {
    preg_match_all('/^\* \*\*(.+?)\*\*/ms', (string) @file_get_contents($path ?? NF_APP_BASE . '/CHANGELOG.md'), $match);
    return array_map(static fn ($title) => trim(preg_replace('/\s+/', ' ', strtr($title, ['`' => '']))), $match[1]);
};
