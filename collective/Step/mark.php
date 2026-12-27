<?php
namespace Collective;

/**
 * Returns a name for everything that is done at once with many ideas: the way by which it came, and a sign of its own. All
 * entries in the history have it as "via", so that they can be taken back together.
 *
 *     preg_match('/^page [a-z0-9]{6}[0-9a-f]{4}$/', Step::mark('page'))  →  1
 *     Step::mark('page') === Step::mark('page')  →  false
 */
return fn (string $via): string => substr($via, 0, 8) . ' ' . base_convert((string) time(), 10, 36) . bin2hex(random_bytes(2));
