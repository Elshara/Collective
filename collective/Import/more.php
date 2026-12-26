<?php
namespace Collective;

/**
 * Adds what only networks of this kind know about a thing: that it is pinned, who may comment on it, how it looks. Which
 * roles somebody had is taken over only if the owner of the network wants that.
 *
 *     $import = Thing::make('import', ['options' => []], cora());
 *     $post = make('post', [], ada());
 *     $import->more($post, ['pinned' => true, 'second' => 'x', 'why' => str_repeat('x', 3000)]);
 *     [$post->pinned, $post->second, strlen($post->why)]  →  [true, null, 2000]
 *     $import->more(ben(), ['role' => 'administrator', 'quiet' => true]);
 *     [ben()->role, ben()->quiet]  →  [null, true]
 */
return function (Import $import, Thing $thing, array $more, bool $isReplaced = true): void {
    $rank = $import->author()->rank();
    $isPerson = $thing->kind === 'person';
    $names = $isPerson ? Export::OF_PEOPLE : Export::OF_THINGS;
    // Members decide about their own things, but not about what moderators have done with them
    if (! in_array('administrator', $rank, true)) { $names = array_diff($names, ['pinned', 'locked', 'featured', 'verified', 'rules', 'why', 'until', 'role', 'groups', 'who']); }
    if (! in_array('owner', $rank, true) || empty($import->options['roles'])) { $names = array_diff($names, ['role', 'groups', 'rules']); }
    $clean = static function (mixed $value, int $depth = 0) use (&$clean): mixed {
        if (is_array($value)) { return $depth > 5 ? [] : array_map(static fn ($one) => $clean($one, $depth + 1), array_slice($value, 0, 500, true)); }
        return is_string($value) ? Input::clean(mb_substr($value, 0, 2000)) : (is_scalar($value) ? $value : null);
    };
    foreach (array_intersect_key($more, array_flip($names)) as $name => $value) {
        if (! $isReplaced && ! in_array($thing->$name, [null, '', []], true)) { continue; }
        $thing->$name = $clean($value);
    }
};
