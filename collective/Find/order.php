<?php
namespace Collective;

/**
 * Returns by what the database sorts: joins, order and values.
 *
 *     (new Find(['sort' => 'newest']))->order()  →  ['', 't.published DESC, t.id DESC', []]
 *     (new Find(['sort' => 'title', 'turn' => true]))->order()  →  ['', 't.title DESC, t.id DESC', []]
 *     (new Find(['sort' => 'field:price']))->order()[1]  →  'CASE WHEN o.idea IS NULL THEN 1 ELSE 0 END, o.number ASC, o.text ASC, t.id DESC'
 *     (new Find(['sort' => 'given', 'ids' => [7, 5]]))->order()[1]  →  'CASE t.id WHEN 7 THEN 0 WHEN 5 THEN 1 ELSE 99999 END ASC, t.id DESC'
 *     (new Find(['sort' => 'nonsense']))->order()[1]  →  't.published DESC, t.id DESC'
 *
 * What somebody has put in order comes in this order, and everything new after it. See Idea/ranks.php.
 *
 *     $album = make('album', [], ada()); $a = make('photo', ['place' => $album->id], ada()); $b = make('photo', ['place' => $album->id], ada()); $c = make('photo', [], ben()); Link::add($album->id, 'holds', $c->id, '', 2);
 *     Idea::keep($b, 'position', 1);
 *     Find::kind('photo', ['in' => $album->id, 'sort' => 'placed'])->ids() === $album->held()  →  true
 *     $album->held()  →  [$b->id, $c->id, $a->id]
 */
return function (Find $find): array {
    $sort = (string) ($find->view['sort'] ?? '');
    $isTurned = ! empty($find->view['turn']);
    if ($sort === '') { $sort = ! empty($find->view['words']) ? 'related' : 'newest'; }
    if (preg_match('/^field:(\w+)$/D', $sort, $match)) {
        $way = $isTurned ? 'DESC' : 'ASC';
        $source = Find::source($match[1]);
        if ($source['column']) { return ['', "{$source['column']} $way, t.id DESC", []]; }
        return ['LEFT JOIN {idea_value} o ON o.idea = t.id AND o.position = 0 AND o.field = \'' . $match[1] . '\'', "CASE WHEN o.idea IS NULL THEN 1 ELSE 0 END, o.number $way, o.text $way, t.id DESC", []];
    }
    if ($sort === 'given') {
        // The order in which the numbers of the ideas are given
        $ids = array_slice(array_map('intval', (array) ($find->view['ids'] ?? [])), 0, 2000);
        return ['', ($ids ? 'CASE t.id ' . implode(' ', array_map(static fn ($id, $n) => "WHEN $id THEN $n", $ids, array_keys($ids))) . ' ELSE 99999 END ' . ($isTurned ? 'DESC' : 'ASC') . ', ' : '') . 't.id DESC', []];
    }
    $measure = Measures::find($sort) ?? Measures::get('newest');
    $isDown = ($measure->down !== false) !== $isTurned;
    $in = (string) (int) ($find->view['in'] ?? $find->view['place'] ?? 0);
    $join = strtr((string) $measure->join, ['{in}' => $in]);
    $sql = strtr(Measure::sql($measure), ['{in}' => $in, '{now}' => (string) time(), '{me}' => (string) (int) $find->person->id, '{random}' => Db::isMysql() ? 'RAND()' : 'RANDOM()']);
    $values = [];
    if (str_contains($sql, '{match}')) {
        // Words in the title count more than words in the text
        $words = trim((string) ($find->view['words'] ?? ''));
        $sql = strtr($sql, ['{match}' => "CASE WHEN t.title = ? THEN 3 WHEN t.title LIKE ? ESCAPE '!' THEN 2 WHEN t.title LIKE ? ESCAPE '!' THEN 1 ELSE 0 END"]);
        $first = strtok($words, " \t\"#@") ?: $words;
        $values = [mb_substr($words, 0, 250), Db::like($words) . '%', '%' . Db::like($first) . '%'];
        return [$join, "$sql DESC, t.score DESC, t.id DESC", $values];
    }
    $way = $isDown ? 'DESC' : 'ASC';
    // Several parts are sorted in the same direction
    $parts = array_map(static fn ($part) => trim($part) . " $way", preg_split('/,(?![^()]*\))/', $sql));
    return [$join, implode(', ', $parts) . ', t.id ' . ($way === 'ASC' && $measure->sql !== 't.title' ? 'ASC' : 'DESC'), $values];
};
