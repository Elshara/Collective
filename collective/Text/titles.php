<?php
namespace Collective;

/**
 * Returns the titles of ideas as part of a sentence.
 *
 *     Text::titles([make('post', ['title' => 'Roses']), make('post', ['title' => 'Slugs'])])  →  '“Roses” and “Slugs”'
 */
return function (array $ideas, int $length = 60): string {
    return Text::list(array_map(static fn ($idea) => t('“{title}”', ['title' => $idea->headline($length)]), array_values($ideas)));
};
