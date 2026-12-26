<?php
namespace Collective;

/**
 * Counts anew how many answers, reactions and so on a thing has, and how high it ranks.
 *
 *     $post = make('post', ['title' => 'Roses']);
 *     make('comment', ['parent' => $post->id, 'text' => 'Nice']);
 *     Link::add(ben()->id, 'likes', $post->id);
 *     $post = $post->recount();
 *     [$post->replies, $post->reactions, $post->shares]  →  [1, 1, 0]
 */
return function (Thing $thing): Thing {
    $links = Db::pairs('SELECT relation, COUNT(*) FROM {link} WHERE target = ? AND relation IN (\'likes\', \'saves\', \'follows\', \'member\') GROUP BY relation', [$thing->id]);
    $counts = ['reactions' => (int) ($links['likes'] ?? 0), 'saves' => (int) ($links['saves'] ?? 0), 'followers' => (int) ($links['follows'] ?? 0), 'members' => (int) ($links['member'] ?? 0),
        'replies' => (int) Db::value('SELECT COUNT(*) FROM {thing} WHERE root = ? AND parent <> 0 AND state IN (\'public\', \'away\')', [$thing->id]),
        'shares' => (int) Db::value('SELECT COUNT(*) FROM {link} l JOIN {thing} t ON t.id = l.source WHERE l.target = ? AND l.relation = \'shares\' AND t.state = \'public\'', [$thing->id])];
    $counts['rating'] = Db::value('SELECT AVG(number) FROM {link} WHERE target = ? AND relation = \'rates\'', [$thing->id]);
    if ($thing->word()->attend) { $counts['members'] = (int) Db::value('SELECT COALESCE(SUM(1 + COALESCE(number, 0)), 0) FROM {link} WHERE target = ? AND relation = \'attends\' AND value = \'yes\'', [$thing->id]); }
    if ($thing instanceof Space && $thing->person && ! Link::exists($thing->person, 'member', $thing->id)) { $counts['members']++; } // whoever has made a space belongs to it
    if ($thing->parent) { $counts['replies'] = (int) Db::value('SELECT COUNT(*) FROM {thing} WHERE parent = ? AND state IN (\'public\', \'away\')', [$thing->id]); }
    foreach ($counts as $name => $count) { $thing->$name = $count; }
    $counts['score'] = $thing->score = Thing::score($thing);
    Db::update('thing', $counts, ['id' => $thing->id]);
    return $thing;
};
