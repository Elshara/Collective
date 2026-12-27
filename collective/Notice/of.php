<?php
namespace Collective;

/**
 * Returns the notices of a person, the latest first. Those that lead to something that is gone are left out.
 *
 *     $post = make('post', ['title' => 'Roses'], ada()); Action::run('like', $post, [], ben());
 *     array_column(Notice::of(ada()), 'type')  →  ['like']
 *     Notice::of(ben())  →  []
 */
return function (Person $person, int $most = 30, int $from = 0, bool $onlyNew = false): array {
    $rows = Db::all('SELECT * FROM {notice} WHERE person = ?' . ($onlyNew ? ' AND seen = 0' : '') . ' ORDER BY created DESC, id DESC LIMIT ' . $most . ' OFFSET ' . $from, [$person->id]);
    foreach ($rows as $n => $row) { $rows[$n]['data'] = (array) json_decode((string) $row['data'], true); }
    Idea::many(array_merge(array_column($rows, 'idea'), array_column($rows, 'actor'), array_column(array_column($rows, 'data'), 'at'))); // all at once
    $list = [];
    foreach ($rows as $row) {
        foreach (['id', 'person', 'idea', 'actor', 'others', 'created', 'seen'] as $name) { $row[$name] = (int) $row[$name]; }
        if (! Notices::exists($row['type']) || $row['idea'] && ! Idea::get($row['idea'])) { continue; }
        $there = Idea::get((int) ($row['data']['at'] ?? $row['idea']));
        if ($there && in_array($there->state, ['deleted', 'hidden'], true) && ! $person->sees($there)) { continue; }
        $list[] = $row;
    }
    return $list;
};
