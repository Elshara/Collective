<?php
namespace Collective;

/**
 * Sends a notice in all the ways that the person has chosen, unless it has been read in the meantime.
 *
 *     $post = make('post', ['title' => 'Roses'], ada()); Action::run('reply', $post, ['text' => 'Lovely'], ben());
 *     $row = Db::row('SELECT * FROM {notice} WHERE person = ?', [ada()->id]);
 *     Notice::deliver($row)  →  ['mail']
 *     Notice::deliver(['seen' => 5] + $row)  →  []
 */
return function (array $row): array {
    $person = Thing::get((int) $row['person']);
    Db::update('notice', ['sent' => time()], ['id' => $row['id']]);
    if ((int) $row['seen'] > 0 || ! $person instanceof Person) { return []; }
    $wants = Notice::wants($person, $row['type']);
    foreach (['person', 'thing', 'actor', 'others'] as $name) { $row[$name] = (int) $row[$name]; }
    $row['data'] = is_array($row['data']) ? $row['data'] : (array) json_decode((string) $row['data'], true);
    $ways = [];
    foreach (Channels::all() as $name => $channel) {
        $isWanted = $name === 'mail' ? $wants['mail'] === 'now' : ($name === 'push' ? $wants['push'] : in_array($name, (array) ($person->notices['ways'] ?? []), true));
        if ($isWanted && $channel->can('send') && $channel->send($person, $row)) { $ways[] = $name; }
    }
    return $ways;
};
