<?php
namespace Collective;

/**
 * Writes a copy anew, with the same choices. The one before is replaced.
 *
 *     $export = Export::begin(ada(), ['what' => 'mine'], 'text')->work(5);
 *     $first = $export->size; make('post', ['text' => '<p>More</p>'], ada()); $export->again(5);
 *     [$export->stage, $export->size > $first]  →  ['finished', true]
 */
return function (Export $export, float $seconds = 15): Export {
    if (! $export->id) { $export->save(); }
    $export->clear(); // a network that was here before may have left something under the same number
    foreach (['at', 'done', 'counts', 'remarks', 'troubles', 'sizes', 'grows', 'size', 'finished', 'error', 'next'] as $name) { $export->$name = null; }
    $export->called = preg_replace('/\d{4}-\d\d-\d\d(?=\.\w+$)/', Time::date(time(), 'Y-m-d'), (string) $export->called);
    [$export->stage, $export->pass, $export->began] = ['running', 'collect', time()];
    $export->save();
    return $seconds ? $export->work($seconds) : $export;
};
