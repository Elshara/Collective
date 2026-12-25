<?php
namespace Collective;

/**
 * Checks an e-mail address.
 *
 *     $field = new Field('mail', ['type' => 'email']);
 *     $field->read(' ada@example.com ')  →  'ada@example.com'
 *     $field->read('ada at example.com')  →  throws
 */
return function (Field $field, mixed $sent, mixed $before = null): ?string {
    $text = is_scalar($sent) ? trim((string) $sent) : '';
    if ($text === '') { return null; }
    if (strlen($text) > 190 || ! filter_var($text, FILTER_VALIDATE_EMAIL)) { throw new Problem(t('Please enter an e-mail address like ada@example.com.'), $field->name); }
    return $text;
};
