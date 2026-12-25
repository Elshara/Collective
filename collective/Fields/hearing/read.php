<?php
namespace Collective;

/**
 * Keeps only what differs from what is usual, so that later changes of the network still count.
 *
 *     $field = new Field('notices', ['type' => 'hearing']);
 *     $field->read(['reply' => ['site' => '1', 'push' => '1', 'mail' => 'never'], 'like' => ['site' => '1', 'push' => '0', 'mail' => 'daily'], 'nonsense' => ['mail' => 'now']])  →  ['reply' => ['mail' => 'never']]
 */
return function (Field $field, mixed $sent, mixed $before = null): ?array {
    $own = [];
    foreach ((array) $sent as $type => $wants) {
        $word = is_string($type) ? Notices::find($type) : null;
        if (! $word || ! is_array($wants)) { continue; }
        foreach (['site', 'push'] as $channel) { if (isset($wants[$channel]) && (bool) $wants[$channel] !== (bool) $word->$channel) { $own[$type][$channel] = (bool) $wants[$channel]; } }
        if (in_array($wants['mail'] ?? '', ['now', 'daily', 'never'], true) && $wants['mail'] !== $word->mail) { $own[$type]['mail'] = $wants['mail']; }
    }
    return $own ?: null;
};
