<?php
namespace Collective;

/**
 * Gives a person or a space the sign of being verified, or takes it away.
 *
 *     Action::run('verify', ben(), [], cora());
 *     ben()->verified > 0  →  true
 */
return function (Idea $idea, array $values): void {
    $idea->verified = match ($values['state'] ?? '') { 'on' => time(), 'off' => null, default => $idea->verified ? null : time() };
};
