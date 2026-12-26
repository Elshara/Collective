<?php
namespace Collective;

/**
 * Returns the present settings, without the password.
 *
 *     (Actions::get('set_mail')->part('before'))([], [])['way']  →  'account'
 */
return function (array $ideas, array $values = []): array {
    $mail = (array) Config::get('mail', []);
    return ['way' => ($mail['transport'] ?? '') === 'mail' && \Collective_Settings::get('mail.tested') ? 'server' : 'account', 'from' => $mail['from'] ?? '', 'user' => ($mail['user'] ?? '') === ($mail['from'] ?? '') ? '' : ($mail['user'] ?? ''), 'per_hour' => $mail['per_hour'] ?? 200]
        + (($mail['transport'] ?? '') === 'smtp' ? ['host' => $mail['host'] ?? '', 'port' => $mail['port'] ?? null, 'secure' => $mail['secure'] ?? null] : []);
};
