<?php
namespace Collective;

/**
 * Checks a text of several lines.
 *
 *     (new Field('note', ['type' => 'plain']))->read(" one\r\ntwo\n\n\n\nthree  ")  →  "one\ntwo\n\nthree"
 *     (new Field('note', ['type' => 'plain', 'most' => 3]))->read('four')  →  throws
 */
return function (Field $field, mixed $sent, mixed $before = null): ?string {
    if (! is_scalar($sent)) { return null; }
    $text = trim(preg_replace(['/\r\n?/', '/[ \t]+$/m', '/\n{3,}/'], ["\n", '', "\n\n"], \Collective_Text::clean((string) $sent)));
    if (mb_strlen($text) > (int) $field->most) { throw new Problem(t('This is too long: {length} characters, but only {most} fit.', ['length' => mb_strlen($text), 'most' => (int) $field->most]), $field->name); }
    return $text === '' ? null : $text;
};
