<?php
namespace Collective;

/**
 * Whether the network can be set up without a code: only soon after the files have been uploaded. Later, strangers could
 * have found the website before its owner did.
 *
 *     $uploaded = max(filectime(NF_APP_BASE . '/index.php'), filectime(NF_APP_BASE . '/install.php'), filectime(NF_APP_BASE . '/runtime/bootstrap.php'), filectime(NF_APP_BASE . '/collective/start.php'));
 *     [Install::isFree($uploaded + 600), Install::isFree($uploaded + 7200)]  →  [true, false]
 */
return function (?int $now = null): bool {
    // An upload can take its time: the last of these files counts
    $uploaded = array_map(static fn ($file) => (int) @filectime(NF_APP_BASE . "/$file"), ['index.php', 'install.php', 'runtime/bootstrap.php', 'collective/start.php']);
    return max($uploaded) > ($now ?? time()) - 3600;
};
