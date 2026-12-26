<?php
namespace Collective;

/**
 * Makes clean HTML of the text of a record. Pictures, sounds and videos in it are taken over; links to other ideas of the
 * old place are prepared for connect.php.
 *
 *     $import = Idea::make('import', ['site' => 'old.example'], ada()); $import->archive = archive(['img/red.png' => file_get_contents(picture()), 'b.md' => 'B']);
 *     $text = $import->text(['text' => 'See ![rose](img/red.png) and [this](b.md), [that](https://x.example/)', 'format' => 'markdown']);
 *     preg_match('~<img src="/files/[^"]+/red\.png" alt="rose" width="80" height="60"~', $text)  →  1
 *     [str_contains($text, '<a href="https://was.invalid/b.md" rel="nofollow ugc">this</a>'), str_contains($text, 'href="https://x.example/"')]  →  [true, true]
 *     $import->text(['text' => '<a href="https://network.example/photos/5-red#top">Red</a>'])  →  '<a href="https://was.invalid/~https%3A%2F%2Fnetwork.example%2Fphotos%2F5-red%23top" rel="nofollow ugc">Red</a>'
 *     $import->text(['text' => '<img src="data:x" data-src="img/gone.png" srcset="a 1x"><script>x</script><!-- a -->1 < 2'])  →  '1 &lt; 2'
 */
return function (Import $import, array $record): string {
    $format = (string) ($record['format'] ?? 'html');
    $html = Markup::html((string) ($record['text'] ?? ''), $format === 'guess' ? Markup::guess((string) $record['text']) : $format);
    $base = (string) ($record['base'] ?? '');
    $from = (string) ($record['url'] ?? '');
    $parts = [];
    foreach ((array) ($record['files'] ?? []) as $file) { if (isset($file['as'])) { $parts[$file['as']] = $file; } }
    // Pictures that a script would have loaded later are in the text twice
    if (preg_match('/\sdata-(lazy-)?(src|original)\s*=/i', $html)) { $html = preg_replace('~<noscript\b.*?</noscript>~is', '', $html) ?? $html; }
    $done = '';
    for ($at = 0; ($start = strpos($html, '<', $at)) !== false;) {
        $done .= substr($html, $at, $start - $at);
        if (substr($html, $start, 4) === '<!--') { $end = strpos($html, '-->', $start); $at = $end === false ? strlen($html) : $end + 3; continue; }
        if (! $tag = Markup::tag($html, $start)) { $done .= '<'; $at = $start + 1; continue; }
        [$name, $isEnd, $has, $at] = $tag;
        if ($name === 'script' || $name === 'style' || $isEnd || ! in_array($name, ['a', 'img', 'audio', 'video', 'source', 'track', 'embed', 'object'], true)) { $done .= substr($html, $start, $at - $start); continue; }
        if ($name === 'a') {
            $address = $has['href'] ?? '';
            $where = isset($parts[$address]) ? ['part' => $address] : $import->address($address, $base, $from);
            $isFile = isset($where['part']) || isset($where['file']) || isset($where['web']) && $import->site && str_contains($where['web'], (string) $import->site)
                && preg_match('~\.(jpe?g|png|gif|webp|avif|pdf|mp3|m4a|ogg|wav|flac|mp4|webm|mov|zip|docx?|xlsx?|pptx?|odt|ods|odp|epub)$~i', (string) parse_url($where['web'], PHP_URL_PATH));
            if ($isFile && ($file = $import->file($parts[$address] ?? ['source' => $address], $base, $from))) { $has['href'] = $file['url']; $import->shown[$address] = true; }
            elseif (isset($where['was']) || isset($where['file'])) { $has['href'] = Import::WAS . implode('/', array_map('rawurlencode', explode('/', (string) reset($where)))); }
            // The network itself, where everything had other numbers: connect.php looks for the new ones
            elseif (isset($where['web'])) { $has['href'] = Text::own($where['web']) === $where['web'] ? $where['web'] : Import::WAS . '~' . rawurlencode($where['web']); }
        } else {
            $address = $has['src'] ?? $has['data'] ?? '';
            if ($address === '' || str_starts_with($address, 'data:')) { $address = $has['data-src'] ?? $has['data-lazy-src'] ?? $has['data-original'] ?? ''; }
            if ($address === '') { continue; }
            $file = $import->file($parts[$address] ?? ['source' => $address], $base, $from);
            $import->shown[$address] = true;
            $where = $file ? null : (isset($parts[$address]) ? null : $import->address($address, $base, $from));
            if (! $file && ! isset($where['web'])) { continue; }
            $has[isset($has['data']) && $name === 'object' ? 'data' : 'src'] = $file['url'] ?? $where['web'];
            unset($has['srcset'], $has['sizes'], $has['data-src'], $has['data-lazy-src'], $has['data-original'], $has['data-srcset']);
            if ($name === 'img' && isset($file['width'], $file['height'])) { $has = array_diff_key($has, ['width' => 0, 'height' => 0]) + ['width' => (string) $file['width'], 'height' => (string) $file['height']]; }
            if (isset($has['poster'])) { $poster = $import->file(['source' => $has['poster']], $base, $from); if ($poster) { $has['poster'] = $poster['url']; } else { unset($has['poster']); } }
        }
        $done .= "<$name";
        foreach ($has as $attribute => $value) { $done .= " $attribute=\"" . htmlspecialchars((string) $value, ENT_COMPAT | ENT_SUBSTITUTE, 'UTF-8') . '"'; }
        $done .= '>';
    }
    return trim(Markup::clean($done . substr($html, $at)));
};
