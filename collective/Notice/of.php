<?php
namespace Collective;

/**
 * Returns the notices of a person, the latest first. Those about things that no longer exist are left out.
 *
 *     $post = make('post', ['title' => 'Roses'], ada()); Action::run('like', $post, [], ben());
 *     array_column(Notice::of(ada()), 'type')  →  ['like']
 *     Notice::of(ben())  →  []
 */
return function (Person $person, int $most = 30, int $from = 0, bool $onlyNew = false): array {
    $rows = Db::all('SELECT * FROM {notice} WHERE person = ?' . ($onlyNew ? ' AND seen = 0' : '') . ' ORDER BY created DESC, id DESC LIMIT ' . $most . ' OFFSET ' . $from, [$person->id]);
    Thing::many(array_merge(array_column($rows, 'thing'), array_column($rows, 'actor'))); // all at once
    $list = [];
    foreach ($rows as $row) {
        foreach (['id', 'person', 'thing', 'actor', 'others', 'created', 'seen'] as $name) { $row[$name] = (int) $row[$name]; }
        $row['data'] = (array) json_decode((string) $row['data'], true);
        if (! Notices::exists($row['type']) || $row['thing'] && ! Thing::get($row['thing'])) { continue; }
        $list[] = $row;
    }
    return $list;
};
