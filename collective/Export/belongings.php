<?php
namespace Collective;

/**
 * Returns what the network knows about a person besides what they have made, as files: name => [what it is, contents].
 *
 *     Action::run('follow', ben(), [], ada());
 *     $files = Export::belongings(ada());
 *     [array_keys($files), str_contains($files['connections.csv'][1], 'follows,person,ben,Ben')]  →  [['connections.csv', 'history.csv', 'settings.json'], true]
 */
return static function (Person $person): array {
    $rows = [['connection', 'kind', 'name', 'title', 'address', 'value', 'since']];
    foreach (Db::all('SELECT l.relation, l.target, l.value, l.created, t.kind, t.name, t.title FROM {link} l JOIN {idea} t ON t.id = l.target WHERE l.source = ? AND l.relation NOT IN (\'reads\', \'unwanted\') ORDER BY l.relation, l.created LIMIT 100000', [$person->id]) as $row) {
        $rows[] = [$row['relation'], $row['kind'], $row['name'], $row['title'], Request::origin() . '/' . (Kinds::find($row['kind'])?->address ?: $row['kind']) . "/$row[target]", (string) $row['value'], $row['created'] ? Time::iso((int) $row['created']) : ''];
    }
    foreach (Db::all('SELECT t.kind, t.name, t.title, l.created FROM {link} l JOIN {idea} t ON t.id = l.source WHERE l.target = ? AND l.relation = \'follows\' ORDER BY l.created LIMIT 100000', [$person->id]) as $row) { $rows[] = ['followed by', $row['kind'], $row['name'], $row['title'], Request::origin() . "/@$row[name]", '', $row['created'] ? Time::iso((int) $row['created']) : '']; }
    $steps = [['when', 'action', 'idea', 'through']];
    foreach (Db::all('SELECT happened, action, idea, via FROM {history} WHERE person = ? ORDER BY id DESC LIMIT 100000', [$person->id]) as $row) { $steps[] = [Time::iso((int) $row['happened']), $row['action'], $row['idea'], strtok($row['via'], ' ')]; }
    $account = Db::row('SELECT email, created, last_seen FROM {account} WHERE screen_name = ?', [$person->name]) ?: [];
    $settings = array_filter(array_intersect_key($person->data, array_flip(['role', 'groups', 'notices', 'mail', 'time_zone', 'currency', 'reading', 'quiet', 'hidden', 'alone', 'digest', 'allows', 'look'])), static fn ($value) => $value !== null && $value !== [] && $value !== '');
    return ['connections.csv' => [t('whom you follow, where you are a member, what you have liked and saved'), Table::write($rows)], 'history.csv' => [t('what you have done'), Table::write($steps)],
        'settings.json' => [t('your account and your settings'), json_encode(['name' => $person->name, 'email' => $account['email'] ?? '', 'since' => empty($account['created']) ? null : Time::iso((int) $account['created']), 'language' => $person->language, 'settings' => $settings], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n"]];
};
