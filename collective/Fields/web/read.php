<?php
namespace Collective;

/**
 * Checks the address of a website.
 *
 *     $field = new Field('web', ['type' => 'web']);
 *     $field->read('example.com/a')  →  'https://example.com/a'
 *     $field->read('http://example.com')  →  'http://example.com'
 *     $field->read('')  →  null
 *     $field->read('javascript:alert(1)')  →  throws
 *     $field->read('my site')  →  throws
 */
return function (Field $field, mixed $sent, mixed $before = null): ?string {
    $text = is_scalar($sent) ? trim((string) $sent) : '';
    if ($text === '' || $text === 'https://' || $text === 'http://') { return null; }
    if (! preg_match('@^[a-z][a-z0-9+.-]*:@i', $text)) { $text = "https://$text"; }
    $host = parse_url($text, PHP_URL_HOST);
    if (! preg_match('@^https?://@i', $text) || ! is_string($host) || preg_match('/[\s<>"\x00-\x1f]/', $text) || ! str_contains($host, '.') || strlen($text) > 2000) { throw new Problem(t('Please enter an address like https://example.com.'), $field->name); }
    return $text;
};
