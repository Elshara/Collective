<?php
namespace Collective;

/**
 * Sends a message to one device. Returns whether the push service has taken it. Devices that no longer exist are forgotten.
 *
 *     Db::insert('account_session', ['id' => 'phone', 'screen_name' => 'ada', 'expires' => time() + 60]);
 *     $phone = Key::pair();
 *     Push::add(ada(), 'phone', ['endpoint' => 'https://push.example/1', 'p256dh' => Crypto::encode(Key::point($phone['public'])), 'auth' => Crypto::encode(random_bytes(16))], 'Phone');
 *     $asked = []; $status = 201;
 *     Http::$instead = function ($url, $options) use (&$asked, &$status) { $asked = [$url, $options['headers']['TTL'], $options['headers']['Content-Encoding']]; return ['status' => $status]; };
 *     [Push::send(Push::devices(ada())[0], ['title' => 'Hello']), $asked]  →  [true, ['https://push.example/1', '172800', 'aes128gcm']]
 *     $status = 410;
 *     [Push::send(Push::devices(ada())[0], ['title' => 'Hello']), Push::devices(ada())]  →  [false, []]
 *     Http::$instead = null;
 */
return function (array $device, array $message, string $topic = ''): bool {
    $place = $device['data'];
    // Push services take 4096 bytes, and the seal needs about a hundred of them
    $text = (string) json_encode($message, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    if (strlen($text) > 3800) { $text = (string) json_encode(['text' => mb_strimwidth((string) ($message['text'] ?? ''), 0, 600, '…')] + $message, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE); }
    try { $body = Push::sealed($text, Crypto::decode((string) $place['p256dh']), Crypto::decode((string) $place['auth'])); }
    catch (\InvalidArgumentException) { Db::exec('DELETE FROM {pass} WHERE id = ?', [$device['id']]); return false; }
    $reply = Http::fetch((string) $place['endpoint'], ['method' => 'POST', 'timeout' => 10, 'maxRedirects' => 0, 'body' => $body,
        'headers' => ['Authorization' => Push::ticket((string) $place['endpoint']), 'Content-Type' => 'application/octet-stream', 'Content-Encoding' => 'aes128gcm', 'TTL' => '172800', 'Urgency' => 'normal'] + ($topic === '' ? [] : ['Topic' => substr(Crypto::encode(hash('sha256', $topic, true)), 0, 32)])]);
    if (in_array($reply['status'], [404, 410], true)) { Db::exec('DELETE FROM {pass} WHERE id = ?', [$device['id']]); }
    $isTaken = $reply['status'] >= 200 && $reply['status'] < 300;
    if ($isTaken) { Db::update('pass', ['used' => time()], ['id' => $device['id']]); }
    return $isTaken;
};
