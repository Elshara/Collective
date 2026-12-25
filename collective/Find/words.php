<?php
namespace Collective;

/**
 * Returns the condition for search words. All words must occur; those in quotation marks must follow each other. A word
 * with # finds a tag, one with @ a person.
 *
 *     $post = make('post', ['title' => 'Red roses', 'text' => 'They smell nice', 'tags' => ['garden']]);
 *     $find = fn ($words) => Find::kind('post', ['words' => $words])->count();
 *     [$find('roses'), $find('ROSE'), $find('nice red'), $find('"smell nice"'), $find('"nice smell"'), $find('tulips'), $find('#garden'), $find('#red')]  →  [1, 1, 1, 1, 0, 0, 1, 0]
 */
return function (string $words): array {
    $where = $values = [];
    $rest = preg_replace_callback('/(?<!\S)([#@])([\p{L}\p{N}_.-]+(?:@[\w.-]+)?)/u', static function ($match) use (&$where, &$values) {
        if ($match[1] === '#') { $where[] = 'EXISTS (SELECT 1 FROM {thing_value} w WHERE w.thing = t.id AND w.field = \'tags\' AND w.text = ?)'; }
        else { $where[] = 't.person IN (SELECT id FROM {thing} WHERE kind = \'person\' AND name = ?)'; }
        $values[] = $match[2];
        return '';
    }, $words) ?? $words;
    [$expressions, $others] = Search::parse($rest);
    if ($expressions) { $where[] = 'MATCH (s.words) AGAINST (? IN BOOLEAN MODE)'; $values[] = implode(' ', $expressions); }
    foreach ($others as $word) { $where[] = "s.words LIKE ? ESCAPE '!'"; $values[] = '%' . Db::like($word) . '%'; }
    return [$where ? '(' . implode(' AND ', $where) . ')' : '1 = 0', $values];
};
