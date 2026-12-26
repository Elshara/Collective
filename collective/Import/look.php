<?php
namespace Collective;

/**
 * Looks through the files of an import: what is it, how much of what, from when, by whom? Nothing is taken over yet.
 *
 *     $import = make('import')->bring([[file_called('<opml version="2.0"><body><outline text="Roses" xmlUrl="https://x.example/feed"/></body></opml>', 'a.opml')->path, 'a.opml']])->look();
 *     [$import->format, $import->found, $import->stage, $import->pass, $import->title]  →  ['opml', ['bookmark' => 1], 'ready', 'build', 'List of feeds (OPML) · a.opml']
 *     make('import')->bring([[file_called('<opml version="2.0"><body></body></opml>', 'a.opml')->path, 'a.opml']])->look()  →  throws
 */
return function (Import $import, float $seconds = 15): Import {
    $word = $import->format ? Formats::get((string) $import->format) : Import::recognise($import->open(), $import->author());
    $import->format = $word->name;
    foreach (['found', 'examples', 'people', 'spots', 'from', 'to', 'total'] as $name) { $import->$name = null; }
    if ($import->web) { $import->site = (string) preg_replace('~^www\.~', '', strtolower((string) parse_url((string) $import->web, PHP_URL_HOST))); }
    $isWhole = $import->unpack(microtime(true) + $seconds);
    if (! $import->total) { throw new Problem(t('There is nothing in this file that could be taken over.')); }
    $import->pass = $isWhole ? 'build' : 'unpack';
    $import->stage = 'ready';
    $import->title = t((string) $word->title) . ' · ' . ($import->site ?: $import->called);
    return $import->save();
};
