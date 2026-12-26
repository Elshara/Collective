<?php
namespace Collective;

/**
 * Writes ideas one after the other, so that a long list never has to be in memory as a whole.
 *
 *     $parts = Format::parts(Formats::get('text'), [make('post', ['title' => 'Roses'])], ['title' => 'New']);
 *     count(iterator_to_array($parts, false)) > 1  →  true
 */
return function (Word $format, iterable $ideas, array $about = []): \Generator {
    yield $format->begin($about);
    $n = 0;
    foreach ($ideas as $idea) {
        $written = $format->item($idea, ['n' => $n] + $about);
        if ($written === '') { continue; } // this format has no use for it
        yield $written;
        $n++;
    }
    yield $format->end(['n' => $n] + $about);
};
