<?php
namespace Collective;

/**
 * Returns the blanks of a text that are still open: name => what is known about it (see Sentence::blank).
 *
 *     array_map(static fn ($blank) => $blank['asks'], Sentence::blanks('Let us meet on ___ at {{where: the lake}}, {{who}} and I!'))  →  ['1' => 'when', 'the lake' => 'where', 'who' => 'who']
 *     Sentence::blanks('Nothing to fill in')  →  []
 */
return function (string $text): array {
    $blanks = [];
    foreach (Sentence::parts($text) as $part) { if (is_array($part) && ! $part['isFilled']) { $blanks[$part['name']] ??= $part; } }
    return $blanks;
};
