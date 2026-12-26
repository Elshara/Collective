<?php
namespace Collective;

/**
 * Connects an idea with the people whose names are in its text, "@ada". Returns the numbers of those who are new.
 *
 *     $post = make('post', ['text' => '<p>Hello @ben and @nobody, mail me at x@cora.example</p>'], ada());
 *     $post->mentions()  →  [ben()->id]
 *     $post->mentions()  →  []
 *     $post->text = 'Hello'; $post->mentions();
 *     Link::targets($post->id, 'mentions')  →  []
 */
return function (Idea $idea): array {
    $people = [];
    if (str_contains($idea->text, '@')) {
        preg_match_all('/(?<![\w.@\/])@([A-Za-z0-9_][\w.-]*(?:@[\w-]+(?:\.[\w-]+)+)?)/u', Text::plain($idea->text), $matches);
        foreach (array_slice(array_unique($matches[1]), 0, 50) as $name) {
            $person = Idea::called('person', rtrim($name, '.-')) ?? (str_contains($name, '@') ? null : Person::of(rtrim($name, '.-')));
            if ($person && $person->id !== $idea->person) { $people[$person->id] = $person->id; }
        }
    }
    $had = Link::targets($idea->id, 'mentions');
    foreach (array_diff($had, $people) as $id) { Link::remove($idea->id, 'mentions', $id); }
    $new = array_values(array_diff($people, $had));
    foreach ($new as $id) { Link::add($idea->id, 'mentions', $id); }
    return $new;
};
