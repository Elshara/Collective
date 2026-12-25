<?php
namespace Collective;

/**
 * Gives a person or a space the sign of being verified, or takes it away.
 *
 *     Action::run('verify', ben(), [], cora());
 *     ben()->verified > 0  →  true
 */
return function (Thing $thing, array $values): void {
    $thing->verified = match ($values['state'] ?? '') { 'on' => time(), 'off' => null, default => $thing->verified ? null : time() };
};
