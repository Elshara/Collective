<?php
namespace Collective;

/**
 * Checks a line of text.
 *
 *     $field = new Field('city', ['title' => 'City', 'most' => 5]);
 *     $field->read("  Rome\n")  →  'Rome'
 *     $field->read('')  →  null
 *     $field->read(['a list'])  →  null
 *     $field->read('Istanbul')  →  throws
 */
return function (Field $field, mixed $sent, mixed $before = null): mixed {
    if (! is_scalar($sent)) { return null; }
    $text = trim(preg_replace('/\s+/u', ' ', \Collective_Text::clean((string) $sent)) ?? '');
    if ($text === '') { return null; }
    $length = mb_strlen($text);
    if ($length > ($most = (int) ($field->most ?? 250))) { throw new Problem(t('This is too long: {length} characters, but only {most} fit.', ['length' => $length, 'most' => $most]), $field->name); }
    if ($length < (int) $field->least) { throw new Problem(t('This is too short: at least {least} characters, please.', ['least' => (int) $field->least]), $field->name); }
    if ($field->pattern && ! preg_match('/^(?:' . str_replace('/', '\/', $field->pattern) . ')$/Du', $text)) { throw new Problem(t('This does not look right.'), $field->name); }
    return $text;
};
