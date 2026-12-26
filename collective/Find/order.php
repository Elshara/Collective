<?php
namespace Collective;

/**
 * Returns by what the database sorts: joins, order and values.
 *
 *     (new Find(['sort' => 'newest']))->order()  →  ['', 't.published DESC, t.id DESC', []]
 *     (new Find(['sort' => 'title', 'turn' => true]))->order()  →  ['', 't.title DESC, t.id DESC', []]
 *     (new Find(['sort' => 'field:price']))->order()[1]  →  'CASE WHEN o.thing IS NULL THEN 1 ELSE 0 END, o.number ASC, o.text ASC, t.id DESC'
 *     (new Find(['sort' => 'given', 'ids' => [7, 5]]))->order()[1]  →  'CASE t.id WHEN 7 THEN 0 WHEN 5 THEN 1 ELSE 99999 END ASC, t.id DESC'
 *     (new Find(['sort' => 'nonsense']))->order()[1]  →  't.published DESC, t.id DESC'
 */
return function (Find $find): array {
    $sort = (string) ($find->view['sort'] ?? '');
    $isTurned = ! empty($find->view['turn']);
    if ($sort === '') { $sort = ! empty($find->view['words']) ? 'related' : 'newest'; }
    if (preg_match('/^field:(\w+)$/D', $sort, $match)) {
        $way = $isTurned ? 'DESC' : 'ASC';
        $source = Find::source($match[1]);
        if ($source['column']) { return ['', "{$source['column']} $way, t.id DESC", []]; }
        return ['LEFT JOIN {thing_value} o ON o.thing = t.id AND o.position = 0 AND o.field = \'' . $match[1] . '\'', "CASE WHEN o.thing IS NULL THEN 1 ELSE 0 END, o.number $way, o.text $way, t.id DESC", []];
    }
    if ($sort === 'given') {
        // The order in which the numbers of the things are given
        $ids = array_slice(array_map('intval', (array) ($find->view['ids'] ?? [])), 0, 2000);
        return ['', ($ids ? 'CASE t.id ' . implode(' ', array_map(static fn ($id, $n) => "WHEN $id THEN $n", $ids, array_keys($ids))) . ' ELSE 99999 END ' . ($isTurned ? 'DESC' : 'ASC') . ', ' : '') . 't.id DESC', []];
    }
    $measure = Measures::find($sort) ?? Measures::get('newest');
    $isDown = ($measure->down !== false) !== $isTurned;
    $sql = strtr(Measure::sql($measure), ['{now}' => (string) time(), '{me}' => (string) (int) $find->person->id, '{random}' => Db::isMysql() ? 'RAND()' : 'RANDOM()']);
    $values = [];
    if (str_contains($sql, '{match}')) {
        // Words in the title count more than words in the text
        $words = trim((string) ($find->view['words'] ?? ''));
        $sql = strtr($sql, ['{match}' => "CASE WHEN t.title = ? THEN 3 WHEN t.title LIKE ? ESCAPE '!' THEN 2 WHEN t.title LIKE ? ESCAPE '!' THEN 1 ELSE 0 END"]);
        $first = strtok($words, " \t\"#@") ?: $words;
        $values = [mb_substr($words, 0, 250), Db::like($words) . '%', '%' . Db::like($first) . '%'];
        return [(string) $measure->join, "$sql DESC, t.score DESC, t.id DESC", $values];
    }
    $way = $isDown ? 'DESC' : 'ASC';
    // Several parts are sorted in the same direction
    $parts = array_map(static fn ($part) => trim($part) . " $way", preg_split('/,(?![^()]*\))/', $sql));
    return [(string) $measure->join, implode(', ', $parts) . ', t.id ' . ($way === 'ASC' && $measure->sql !== 't.title' ? 'ASC' : 'DESC'), $values];
};
