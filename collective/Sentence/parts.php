<?php
namespace Collective;

/**
 * Divides a text into what stands there and its blanks, the open and the filled ones. Code, links and lines that consist
 * of nothing but a blank stay as they are.
 *
 *     $parts = Sentence::parts('<p>My {{flower}} is ___.</p>');
 *     [$parts[0], $parts[1]['name'], $parts[2], $parts[3]['name'], $parts[4]]  →  ['<p>My ', 'flower', ' is ', '2', '.</p>']
 *     Sentence::parts('<p>________</p><pre>{{x}} ___</pre><p>a___b {{date}}</p>')  →  ['<p>________</p><pre>{{x}} ___</pre><p>a___b {{date}}</p>']
 *     $parts = Sentence::parts('<p>I like <data class="filled" value="flower">red <b>roses</b></data></p>');
 *     [$parts[1]['name'], $parts[1]['html'], $parts[1]['isFilled']]  →  ['flower', 'red <b>roses</b>', true]
 */
return function (string $html): array {
    if (! str_contains($html, '{{') && ! str_contains($html, '___') && ! str_contains($html, 'class="filled"')) { return [$html]; }
    preg_match_all('@<(code|pre|kbd|samp|style|script|textarea|a|button|select|svg|math)\b[^>]*>.*?</\1\s*>(*SKIP)(*FAIL)|<data class="filled" value="([^"]*)">(.*?)</data>|<[^>]*>(*SKIP)(*FAIL)|\{\{([^{}<>]{0,500})\}\}|(?<![\w_])_{3,}(?![\w_])@siu', $html, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
    $read = static fn (string $text) => html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    // The words in the same paragraph, before or after a blank
    $near = static function (string $side, bool $isBefore) use ($read): string {
        $side = preg_replace('/\{\{[^{}<>]*\}\}|_{3,}/u', '…', $side) ?? $side;
        $lines = preg_split('@</?(?:p|div|li|td|th|h[1-6]|br|ul|ol|table|tr|dd|dt|blockquote|summary|figcaption|section)\b[^>]*>@i', $isBefore ? mb_strcut($side, max(0, strlen($side) - 3000)) : mb_strcut($side, 0, 3000));
        return trim(preg_replace('/\s+/u', ' ', $read(strip_tags((string) ($isBefore ? end($lines) : $lines[0])))) ?? '');
    };
    $parts = $names = [];
    $at = $number = 0;
    foreach ($matches as $match) {
        [$found, $start] = $match[0];
        $end = $start + strlen($found);
        $isFilled = ($match[2][1] ?? -1) >= 0;
        $inside = $isFilled ? $read($match[2][0]) : trim($read($match[4][0] ?? ''));
        if (! $isFilled && preg_match('/^[a-z_]+$/D', $inside) && Placeholders::exists($inside)) { continue; } // is filled in by itself
        [$before, $after] = [$near(substr($html, 0, $start), true), $near(substr($html, $end), false)];
        if ($found[0] === '_' && $before === '' && $after === '') { continue; }
        $blank = Sentence::blank($inside, ++$number, $before, $after) + ['isFilled' => $isFilled, 'html' => $isFilled ? $match[3][0] : ''];
        if ($start > $at) { $parts[] = substr($html, $at, $start - $at); }
        $parts[] = $blank + ['isAgain' => isset($names[$blank['name']])];
        $names[$blank['name']] = true;
        $at = $end;
    }
    if ($at < strlen($html)) { $parts[] = substr($html, $at); }
    return $parts;
};
