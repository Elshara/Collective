<?php
namespace Collective;

/**
 * Takes a picture, sound or video out of a text that has been taken over, because the field for it is empty: the first one,
 * or ($isLast) one that stands alone at the end. Returns the file and the rest of the text, or null.
 *
 *     $import = Thing::make('import', [], ada());
 *     $import->taken = ['web x' => $red = ['id' => 5, 'url' => '/files/ab/abc/red.png', 'name' => 'red.png', 'type' => 'image/png']];
 *     [$file, $rest] = $import->lift('<p>One</p><figure><img src="/files/ab/abc/red.png?width=800" alt="A rose"></figure><p>Two</p>', 'image/*');
 *     [$file['id'], $file['alt'], $rest]  →  [5, 'A rose', '<p>One</p><p>Two</p>']
 *     $import->lift('<p>One <img src="/files/ab/abc/red.png"></p>', 'image/*', true)  →  null
 *     $import->lift('<p>One</p><figure><img src="/files/ab/abc/red.png"></figure>', 'image/*', true)[1]  →  '<p>One</p>'
 *     $import->lift('<p><img src="https://x.example/a.png"></p>', 'image/*')  →  null
 */
return function (Import $import, string $text, string $accept, bool $isLast = false): ?array {
    $one = '(?:<a\b[^>]*>\s*)?<(?:img|video|audio)\b[^>]*?\ssrc="(/files/[^"?]+)[^"]*"[^>]*>(?:[^<]*(?:<a\b[^>]*>[^<]*</a>)?\s*</(?:video|audio)>)?(?:\s*</a>)?';
    $alone = "<(figure|p)\\b[^>]*>\\s*$one\\s*</\\1>";
    $files = [];
    foreach ((array) $import->taken as $file) { if (isset($file['url'])) { $files[$file['url']] = $file; } }
    foreach ($isLast ? ["~$alone\\s*$~i"] : ["~$alone~i", "~()$one~i"] as $pattern) {
        if (! preg_match_all($pattern, $text, $found, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) { continue; }
        foreach ($found as $match) {
            $file = $files[html_entity_decode($match[2][0], ENT_QUOTES | ENT_HTML5, 'UTF-8')] ?? null;
            if (! $file || ! File::fits($file, $accept)) { continue; }
            $alt = preg_match('~\salt="([^"]+)"~', $match[0][0], $part) ? html_entity_decode($part[1], ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
            return [($alt === '' ? [] : ['alt' => mb_substr($alt, 0, 1500)]) + $file, trim(substr($text, 0, $match[0][1]) . substr($text, $match[0][1] + strlen($match[0][0])))];
        }
    }
    return null;
};
