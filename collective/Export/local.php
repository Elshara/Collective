<?php
namespace Collective;

/**
 * Takes the pictures and files of this network that a text shows along, and makes their addresses relative. "Up" leads from
 * the file with the text to the top of the package. Works with HTML, Markdown and JSON alike.
 *
 *     $file = File::add(picture(), 'rose.png', ada());
 *     $export = make('export', ['options' => ['files' => true]], ada());
 *     $export->local('<img src="https://network.example' . $file['url'] . '?width=1200">', '../')  →  '<img src="../files/rose.png">'
 *     make('export', ['options' => ['files' => false]], ada())->local('<img src="' . $file['url'] . '">')  →  '<img src="https://network.example' . $file['url'] . '">'
 */
return function (Export $export, string $text, string $up = '', int $width = 0): string {
    $origin = Request::origin();
    return preg_replace_callback('~(?:' . preg_quote($origin, '~') . ')?/files/([\w-]{2})/(\1[\w-]{18,62})/([^"\'\s<>\\\\?#()]+)(\?[\w=;,.:%-]*(?:&(?:amp;)?[\w=;,.:%-]+)*)?~', static function ($match) use ($export, $up, $width, $origin) {
        $name = empty($export->options['files']) ? null : $export->take($match[2], rawurldecode($match[3]), $width);
        return $name === null ? (str_starts_with($match[0], '/') ? $origin : '') . $match[0] : $up . implode('/', array_map('rawurlencode', explode('/', $name)));
    }, $text);
};
