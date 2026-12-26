<?php
namespace Collective;

/**
 * Translates a condition for the database.
 *
 *     $find = new Find();
 *     $find->condition(['title', 'is', 'Roses'])  →  ['t.title = ?', ['Roses']]
 *     $find->condition(['any', [['replies', 'more', 5], ['views', 'more', 100]]])  →  ['(t.replies > ? OR t.views > ?)', [5.0, 100.0]]
 *     $find->condition(['tags', 'isnt', 'roses'])  →  ['NOT (EXISTS (SELECT 1 FROM {thing_value} v WHERE v.thing = t.id AND v.field = ? AND v.text = ?))', ['tags', 'roses']]
 *     $find->condition(['title', 'strange', 'x'])  →  ['1 = 0', []]
 */
return function (Find $find, array $condition): array {
    [$field, $name, $wants] = array_values($condition) + ['', '', null];
    if (in_array($field, ['any', 'all', 'not'], true)) {
        $parts = $values = [];
        foreach ((array) $name as $one) { [$sql, $more] = $find->condition((array) $one); $parts[] = $sql; array_push($values, ...$more); }
        if (! $parts) { return ['1 = 1', []]; }
        $sql = '(' . implode($field === 'any' ? ' OR ' : ' AND ', $parts) . ')';
        return [$field === 'not' ? "NOT $sql" : $sql, $values];
    }
    $word = is_string($name) && is_string($field) && preg_match('/^\w+$/D', $field) ? Conditions::find($name) : null;
    if (! $word) { return ['1 = 0', []]; }
    if ($word->not) { [$sql, $values] = $find->condition([$field, $word->not, $wants]); return ["NOT ($sql)", $values]; }
    $me = $find->person->id;
    if ($word->relation) {
        $values = (array) $word->values;
        return ['EXISTS (SELECT 1 FROM {link} l WHERE l.source = ? AND l.relation = ? AND l.target = t.id' . ($values ? ' AND l.value IN (' . Db::marks($values) . ')' : '') . ')', [$me, is_string($word->relation) ? $word->relation : (string) $wants, ...$values]];
    }
    $source = Find::source($field);
    $isNumber = $word->numeric || in_array($source['type'], ['number', 'time', 'person', 'place'], true) && $word->takes !== 'text' && ! $word->pattern;
    if ($word->exists) { return $source['column'] ? [in_array($source['type'], ['text'], true) ? "{$source['column']} <> ''" : "COALESCE({$source['column']}, 0) <> 0", []] : ['EXISTS (SELECT 1 FROM {thing_value} v WHERE v.thing = t.id AND v.field = ?)', [$field]]; }
    $has = $source['column'] ?? ($isNumber && $source['type'] !== 'text' || $word->numeric ? 'v.number' : 'v.text');
    $list = $word->takes === 'values' ? array_values(is_array($wants) ? $wants : array_map('trim', explode(',', (string) $wants))) : ($word->takes === 'two' ? array_values((array) $wants) + [0, 0] : ($word->takes === '' ? [] : [$wants]));
    if (count($list) === 0 && $word->takes === 'values') { return ['1 = 0', []]; }
    $values = [];
    foreach ($list as $one) {
        if (in_array($source['type'], ['person', 'place'], true) && ! is_numeric($one)) { $one = Thing::written((string) $one, $source['type'] === 'person' ? ['person'] : [])?->id ?? 0; }
        elseif ($source['type'] === 'time' && ! in_array($word->takes, ['days'], true)) { $one = Time::of($one) ?? 0; }
        elseif ($isNumber && ! $source['column'] && $source['type'] === 'number' || $word->numeric) { $one = is_numeric($one) ? (float) $one : 0.0; }
        $values[] = $word->pattern ? str_replace('{}', Db::like((string) $one), $word->pattern) : (is_scalar($one) ? $one : '');
    }
    $sql = strtr((string) $word->sql, ['{has}' => $has, '{now}' => (string) time(), '{me}' => (string) $me, '{wants}' => $word->takes === 'values' ? Db::marks($values) : '?']);
    return $source['column'] ? [$sql, $values] : ["EXISTS (SELECT 1 FROM {thing_value} v WHERE v.thing = t.id AND v.field = ? AND $sql)", array_merge([$field], $values)];
};
