<?php
namespace Collective;

/**
 * Escapes a text and makes links of the addresses in it.
 *
 *     Text::links('a@b.example & www.example.com')  →  'a@b.example &amp; <a href="https://www.example.com" rel="nofollow ugc noopener">www.example.com</a>'
 *     Text::links('(https://en.example/wiki/A_(b))')  →  '(<a href="https://en.example/wiki/A_(b)" rel="nofollow ugc noopener">en.example/wiki/A_(b)</a>)'
 */
return function (string $text): string {
    $html = '';
    $position = 0;
    preg_match_all('@(?<![\w/])(?:https?://|www\.)[^\s<>"]+@iu', $text, $matches, PREG_OFFSET_CAPTURE);
    foreach ($matches[0] as [$address, $start]) {
        // Punctuation at the end belongs to the sentence, and so does a bracket that was not opened in the address
        while ($address !== '' && (preg_match('/[.,;:!?\'*]$/', $address) || substr($address, -1) === ')' && substr_count($address, ')') > substr_count($address, '('))) { $address = substr($address, 0, -1); }
        $html .= htmlspecialchars(substr($text, $position, $start - $position), ENT_NOQUOTES | ENT_SUBSTITUTE);
        $target = stripos($address, 'http') === 0 ? $address : "https://$address";
        $shown = preg_replace('@^https?://@i', '', $address);
        $html .= '<a href="' . htmlspecialchars($target, ENT_QUOTES | ENT_SUBSTITUTE) . '" rel="nofollow ugc noopener">' . htmlspecialchars(mb_strlen($shown) > 50 ? mb_substr($shown, 0, 48) . '…' : $shown, ENT_NOQUOTES | ENT_SUBSTITUTE) . '</a>';
        $position = $start + strlen($address);
    }
    return $html . htmlspecialchars(substr($text, $position), ENT_NOQUOTES | ENT_SUBSTITUTE);
};
