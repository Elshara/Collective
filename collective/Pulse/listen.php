<?php
namespace Collective;

/**
 * Returns what an element needs so that the page notices when something new has happened to a person or a thing: the
 * script pulse.js looks at a tiny file, which costs the server next to nothing.
 *
 *     $facts = Pulse::listen(ada(), 'page');
 *     [$facts['data-does'], $facts['data-for'], $facts['data-beat'] === Pulse::file(ada()->id)]  →  ['pulse', 'page', true]
 *     is_file(Files::root() . '/pulse/' . $facts['data-beat'] . '.txt')  →  true
 */
return function (Thing $about, string $for): array {
    if (! is_file(Files::root() . '/pulse/' . Pulse::file($about->id) . '.txt')) { Pulse::beat($about); }
    return ['data-does' => 'pulse', 'data-beat' => Pulse::file($about->id), 'data-for' => $for];
};
