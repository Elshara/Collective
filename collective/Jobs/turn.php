<?php
namespace Collective;

/** After the owner has changed the kind of answer that a question wants: takes over what has been answered so far, as far as it fits. */
return ['title' => 'Takes over answers into another form', 'do' => static function (array $data): void {
    [$in, $to] = str_contains((string) $data['to'], '.') ? explode('.', $data['to'], 2) : ['', (string) $data['to']];
    $from = $in === '' ? (string) $data['from'] : substr((string) $data['from'], strlen($in) + 1);
    $kind = Kinds::find((string) $data['kind']);
    $holder = $kind && $in !== '' ? Field::all($kind->name)[$in] ?? null : null;
    $field = $in === '' ? ($kind ? Field::all($kind->name)[$to] ?? null : null) : ($holder ? Field::list((array) $holder->fields)[$to] ?? null : null);
    if (! $field) { return; } // taken back meanwhile
    $was = new Field($from, (array) $data['was']);
    $ids = Db::column('SELECT id FROM {idea} WHERE kind = ? AND id > ? AND data LIKE ? ORDER BY id LIMIT 200', [$kind->name, (int) ($data['after'] ?? 0), "%\"$from\":%"]);
    foreach (Idea::many($ids) as $idea) {
        // Whoever has answered anew has said it better
        $turn = static fn (array $values) => ($values[$to] ?? null) !== null && $idea->changed > (int) $data['since'] ? null : Field::turned($was, $field, $values[$from] ?? null);
        if ($in === '') { $value = $turn($idea->data); if ($value !== null) { $idea->keep($to, $value); } continue; }
        $rows = (array) $idea->$in;
        $isOne = ! array_is_list($rows);
        $new = array_map(static function ($row) use ($turn, $to) { $value = is_array($row) ? $turn($row) : null; return $value === null ? $row : [$to => $value] + $row; }, $isOne ? [$rows] : $rows);
        if ($new !== ($isOne ? [$rows] : $rows)) { $idea->keep($in, $isOne ? $new[0] : $new); }
    }
    if (count($ids) === 200) { Job::add('turn', ['after' => (int) end($ids)] + $data); }
}];
