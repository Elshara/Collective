<?php
namespace Collective;

/**
 * Writes things one after the other, so that a long list never has to be in memory as a whole.
 *
 *     $parts = Format::parts(Formats::get('text'), [make('post', ['title' => 'Roses'])], ['title' => 'New']);
 *     count(iterator_to_array($parts, false)) > 1  →  true
 */
return function (Word $format, iterable $things, array $about = []): \Generator {
    yield $format->begin($about);
    $n = 0;
    foreach ($things as $thing) {
        $written = $format->item($thing, ['n' => $n] + $about);
        if ($written === '') { continue; } // this format has no use for it
        yield $written;
        $n++;
    }
    yield $format->end(['n' => $n] + $about);
};
