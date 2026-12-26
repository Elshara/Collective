<?php
namespace Collective;

/**
 * Makes the line with which the network shows a push service who it is (VAPID, RFC 8292). It is valid for half a day, for
 * this service only.
 *
 *     $line = Push::ticket('https://push.example/abc');
 *     preg_match('/^vapid t=([\w-]+)\.([\w-]+)\.([\w-]+), k=([\w-]+)$/', $line, $part)  →  1
 *     $claims = json_decode(Crypto::decode($part[2]), true);
 *     [$claims['aud'], $claims['sub']]  →  ['https://push.example', 'https://network.example']
 *     Key::isSigned("$part[1].$part[2]", Crypto::decode($part[3]), Key::fromPoint(Crypto::decode($part[4])))  →  true
 */
return function (string $endpoint): string {
    $keys = Push::keys();
    $service = parse_url($endpoint, PHP_URL_SCHEME) . '://' . parse_url($endpoint, PHP_URL_HOST) . (($port = parse_url($endpoint, PHP_URL_PORT)) ? ":$port" : '');
    $text = Crypto::encode('{"typ":"JWT","alg":"ES256"}') . '.' . Crypto::encode((string) json_encode(['aud' => $service, 'exp' => time() + 43200, 'sub' => Request::origin()], JSON_UNESCAPED_SLASHES));
    return "vapid t=$text." . Crypto::encode(Key::signed($text, $keys['private'])) . ', k=' . Crypto::encode(Key::point($keys['public']));
};
