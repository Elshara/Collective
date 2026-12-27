<?php
namespace Collective;

/**
 * Divides a typed line into words, as a terminal does: what stands in quotation marks is one word.
 *
 *     Terminal::split('post "The roses are out" --tags=roses')  →  ['post', 'The roses are out', '--tags=roses']
 *     Terminal::split('tag 17 --add="red roses" ')  →  ['tag', '17', '--add=red roses']
 *     Terminal::split("post Don't “look back”")  →  ['post', "Don't", 'look back']
 */
return function (string $line): array {
    preg_match_all('/(?:"(?:[^"\\\\]|\\\\.)*"|(?<!\S|=)\'[^\']*\'(?!\S)|(?<==)\'[^\']*\'|“[^”]*”|\S)+?(?=\s|$)/u', $line, $match);
    return array_map(static fn ($word) => preg_replace_callback('/"((?:[^"\\\\]|\\\\.)*)"|(?<![^=])\'([^\']*)\'$|“([^”]*)”/u', static fn ($part) => preg_replace('/\\\\(["\\\\])/', '$1', $part[1] !== '' ? $part[1] : (($part[2] ?? '') !== '' ? $part[2] : ($part[3] ?? ''))), $word), $match[0]);
};
