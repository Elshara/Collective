<?php
namespace Collective;

/**
 * Checks whether the parts of PHP that a word names are there.
 *
 *     $word = new Word('Checkups', 'test', ['parts' => ['json'], 'gives' => 'It works.', 'without' => 'It does not work yet.']);
 *     Checkup::parts($word)  →  ['good', 'It works.']
 *     $word = new Word('Checkups', 'test', ['parts' => ['json', 'magic'], 'gives' => 'It works.', 'without' => 'It does not work yet.', 'isNeeded' => true]);
 *     Checkup::parts($word)  →  ['bad', 'It does not work yet.', Host::says('part', ['name' => 'magic'])]
 *     $word = new Word('Checkups', 'test', ['parts' => ['magic', 'wonder'], 'without' => 'Nothing works.']);
 *     Checkup::parts($word)[2]  →  Host::says('part', ['name' => ['magic', 'wonder']])
 */
return function (Word $word): array {
    $missing = Host::lacks(...(array) $word->parts);
    if (! $missing) { return ['good', t((string) $word->gives)]; }
    return [$word->isNeeded ? 'bad' : 'warn', t((string) $word->without), Host::says('part', ['name' => array_map('strtolower', $missing)])];
};
