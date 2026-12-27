<?php
namespace Collective;

/**
 * Returns the numbers of the ideas that are meant: by number, address, name or title.
 *
 *     $post = make('post', ['title' => 'Slugs and roses'], ada());
 *     Command::ideas(['5,6', '7', 'Slugs and roses', $post->url()]) === [5, 6, 7, $post->id]  →  true
 *     Command::ideas(['@ada']) === [ada()->id]  →  true
 *     Command::ideas(['Something else'])  →  throws
 *
 * Whoever may not see an idea does not learn that there is one of this name.
 *
 *     make('post', ['title' => 'My diary', 'audience' => 'me'], ada()); Person::current(ben());
 *     Command::ideas(['My diary'])  →  throws
 *     Person::current(ada());
 *     count(Command::ideas(['My diary']))  →  1
 */
return function (array $words): array {
    $ids = [];
    foreach ($words as $word) {
        if (preg_match('/^\d+(?:,\d+)*,?$/D', $word)) { array_push($ids, ...array_map('intval', array_filter(explode(',', $word)))); continue; }
        $idea = Idea::written($word);
        if (! $idea || ! Person::current()->sees($idea)) { throw new Problem(t('There is no idea “{word}”. Its number, its address or its title in quotation marks would find it.', ['word' => $word]), '', 404); }
        $ids[] = $idea->id;
    }
    return array_values(array_unique($ids));
};
