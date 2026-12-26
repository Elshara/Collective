<?php
namespace Collective;

/**
 * Counts anew how many answers, reactions and so on an idea has, and how high it ranks.
 *
 *     $post = make('post', ['title' => 'Roses']);
 *     make('comment', ['parent' => $post->id, 'text' => 'Nice']);
 *     Link::add(ben()->id, 'likes', $post->id);
 *     $post = $post->recount();
 *     [$post->replies, $post->reactions, $post->shares]  →  [1, 1, 0]
 */
return function (Idea $idea): Idea {
    $links = Db::pairs('SELECT relation, COUNT(*) FROM {link} WHERE target = ? AND relation IN (\'likes\', \'saves\', \'follows\', \'member\') GROUP BY relation', [$idea->id]);
    $counts = ['reactions' => (int) ($links['likes'] ?? 0), 'saves' => (int) ($links['saves'] ?? 0), 'followers' => (int) ($links['follows'] ?? 0), 'members' => (int) ($links['member'] ?? 0),
        'replies' => (int) Db::value('SELECT COUNT(*) FROM {idea} WHERE root = ? AND parent <> 0 AND state IN (\'public\', \'away\')', [$idea->id]),
        'shares' => (int) Db::value('SELECT COUNT(*) FROM {link} l JOIN {idea} t ON t.id = l.source WHERE l.target = ? AND l.relation = \'shares\' AND t.state = \'public\'', [$idea->id])];
    $counts['rating'] = Db::value('SELECT AVG(number) FROM {link} WHERE target = ? AND relation = \'rates\'', [$idea->id]);
    if ($idea->word()->attend) { $counts['members'] = (int) Db::value('SELECT COALESCE(SUM(1 + COALESCE(number, 0)), 0) FROM {link} WHERE target = ? AND relation = \'attends\' AND value = \'yes\'', [$idea->id]); }
    if ($idea instanceof Space && $idea->person && ! Link::exists($idea->person, 'member', $idea->id)) { $counts['members']++; } // whoever has made a space belongs to it
    if ($idea->parent) { $counts['replies'] = (int) Db::value('SELECT COUNT(*) FROM {idea} WHERE parent = ? AND state IN (\'public\', \'away\')', [$idea->id]); }
    foreach ($counts as $name => $count) { $idea->$name = $count; }
    $counts['score'] = $idea->score = Idea::score($idea);
    Db::update('idea', $counts, ['id' => $idea->id]);
    return $idea;
};
