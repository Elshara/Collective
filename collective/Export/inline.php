<?php
namespace Collective;

/**
 * Puts pictures into the text itself, so that one file can be read without the network. Large pictures are made smaller;
 * after 150 MB, pictures are only linked.
 *
 *     $file = File::add(picture(40, 30), 'rose.png', ada());
 *     $export = make('export', ['options' => ['files' => true]], ada());
 *     str_starts_with($export->inline('<img src="' . $file['url'] . '">'), '<img src="data:image/')  →  true
 */
return function (Export $export, string $html): string {
    return preg_replace_callback('~(<img\b[^>]*?\ssrc=")(?:' . preg_quote(Request::origin(), '~') . ')?/files/([\w-]{2})/(\2[\w-]{18,62})/([^"?#]+)(?:\?[^"#]*)?(")~i', static function ($match) use ($export) {
        $path = Files::path($match[3], rawurldecode($match[4]));
        if (! is_file($path)) { return $match[0]; }
        $path = Images::copyFor($path, ['width' => 1000]) ?: $path;
        $sizes = (array) $export->sizes;
        $type = Files::TYPES[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? '';
        if (! str_starts_with($type, 'image/') || filesize($path) > 3000000 || ($sizes['inline'] ?? 0) + filesize($path) > 150000000) { return $match[0]; }
        $sizes['inline'] = ($sizes['inline'] ?? 0) + filesize($path);
        $export->sizes = $sizes;
        return "$match[1]data:$type;base64," . base64_encode((string) file_get_contents($path)) . $match[5];
    }, $html);
};
