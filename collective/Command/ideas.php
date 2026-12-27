<?php
namespace Collective;

/**
 * Returns the numbers of the ideas that are meant: by number, address, name or title.
 *
 *     $post = make('post', ['title' => 'Slugs and roses'], ada());
 *     Command::ideas(['5,6', '7', 'Slugs and roses', $post->url()]) === [5, 6, 7, $post->id]  →  true
 *     Command::ideas(['@ada']) === [ada()->id]  →  true
 *     Command::ideas(['Something else'])  →  throws
 */
return function (array $words): array {
    $ids = [];
    foreach ($words as $word) {
        if (preg_match('/^\d+(?:,\d+)*,?$/D', $word)) { array_push($ids, ...array_map('intval', array_filter(explode(',', $word)))); continue; }
        $ids[] = (Idea::written($word) ?? throw new Problem(t('There is no idea “{word}”. Its number, its address or its title in quotation marks would find it.', ['word' => $word]), '', 404))->id;
    }
    return array_values(array_unique($ids));
};
