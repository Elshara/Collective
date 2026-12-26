<?php
namespace Collective;

/**
 * Remembers a device of a person. Each browser has one place; when it asks again, the old one is replaced.
 *
 *     Db::insert('account_session', ['id' => 'pc', 'screen_name' => 'ada', 'expires' => time() + 60]);
 *     foreach (['1', '2'] as $n) { Push::add(ada(), 'pc', ['endpoint' => "https://push.example/$n", 'p256dh' => 'x', 'auth' => 'y'], 'Browser'); }
 *     array_column(array_column(Push::devices(ada()), 'data'), 'endpoint')  →  ['https://push.example/2']
 */
return function (Person $person, string $session, array $subscription, string $title): int {
    $code = hash('sha256', (string) $subscription['endpoint']);
    Db::exec('DELETE FROM {pass} WHERE type = \'device\' AND (session = ? OR code = ?)', [$session, $code]);
    return (int) Db::insert('pass', ['person' => $person->id, 'type' => 'device', 'code' => $code, 'session' => $session, 'title' => mb_substr($title, 0, 100), 'data' => json_encode(array_intersect_key($subscription, ['endpoint' => 0, 'p256dh' => 0, 'auth' => 0]), JSON_UNESCAPED_SLASHES), 'created' => time(), 'used' => 0, 'expires' => 0]);
};
