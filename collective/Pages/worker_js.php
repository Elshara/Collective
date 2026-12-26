<?php
namespace Collective;

/**
 * The script that the browser keeps running in the background: it shows notices, keeps the last pages for times without
 * connection, and takes what other programs share. It is put together from the files in Scripts/Worker.
 */
return ['title' => 'Worker', 'at' => 'worker.js', 'isData' => true, 'open' => true, 'starts' => false, 'type' => 'text/javascript; charset=utf-8', 'show' => static function (Page $page): string {
    $page->headers['Service-Worker-Allowed'] = '/';
    $text = 'const version = ' . json_encode(Look::version()) . ', offline = ' . json_encode('/offline?for=' . Look::version(), JSON_UNESCAPED_SLASHES) . ";\n";
    foreach (glob(ROOT . '/Scripts/Worker/*.js') ?: [] as $file) { $text .= "\n" . file_get_contents($file); }
    return $text;
}];
