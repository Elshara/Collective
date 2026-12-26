<?php
namespace Collective;

/**
 * Completes an address as people write it.
 *
 *     Tool::address('roses.example/a')  →  'https://roses.example/a'
 *     Tool::address('ada@roses.example')  →  'mailto:ada@roses.example'
 *     Tool::address('+49 30 123456')  →  'tel:+4930123456'
 *     [Tool::address('/people'), Tool::address('#top'), Tool::address('people')]  →  ['/people', '#top', '/people']
 *     Tool::address('javascript:x()')  →  throws
 */
return function (string $text, string $field = 'address'): string {
    $text = trim($text);
    if ($text === '') { return ''; }
    if (preg_match('/^[^\s@\/:]+@[^\s@\/]+\.[^\s@\/]+$/', $text)) { return "mailto:$text"; }
    if (preg_match('/^\+?[\d\s()\/.-]{6,}$/', $text)) { return 'tel:' . preg_replace('/[^\d+]/', '', $text); }
    if (! preg_match('/^([a-z][a-z0-9+.-]*:|[\/#?])/i', $text)) { $text = preg_match('/^[^\s\/]+\.[a-z]{2,}([:\/?#]|$)/i', $text) ? "https://$text" : "/$text"; }
    if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $text) && \Collective_Html::address($text, ['http', 'https', 'mailto', 'tel', 'sms', 'geo', 'matrix', 'xmpp', 'irc', 'ircs', 'magnet', 'ftp', 'bitcoin', 'web+ap']) === '') { throw new Problem(t('This address cannot be used.'), $field); }
    return $text;
};
