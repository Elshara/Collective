<?php
namespace Collective;

/**
 * Cuts a connection. Returns whether there was one.
 *
 *     $post = make('post');
 *     Link::add(ada()->id, 'saves', $post->id);
 *     Link::remove(ada()->id, 'saves', $post->id)  →  true
 *     Link::remove(ada()->id, 'saves', $post->id)  →  false
 */
return function (int $source, string $relation, int $target): bool {
    Person::forgetRoles();
    if (Step::$open) { Step::connects($source, $relation, $target); }
    Link::learn($source, $relation, $target, null);
    $isGone = Db::exec('DELETE FROM {link} WHERE source = ? AND relation = ? AND target = ?', [$source, $relation, $target]) > 0;
    unset(Button::$counts[$target]);
    if ($isGone && $relation === 'holds') { Idea::$tallies = []; Idea::get($source)?->repaint(); }
    return $isGone;
};
