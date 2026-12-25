<?php
namespace Collective;

/**
 * Returns the text without its formatting.
 *
 *     (new Field('text', ['type' => 'rich']))->text('<p>Hello <b>you</b></p>')  →  'Hello you'
 */
return function (Field $field, mixed $value): string {
    return Text::plain(is_array($value) ? $value['html'] : $value);
};
