<?php
namespace Collective;

/**
 * Shows a link that opens an e-mail program. The address is written so that simple harvesting programs do not find it.
 *
 *     (new Field('mail', ['type' => 'email']))->show('a@b.example')  →  '<a href="mailto:a&#64;b.example">a&#64;b.example</a>'
 */
return function (Field $field, mixed $value, ?Thing $thing = null): Html {
    return is_string($value) ? Html::raw(str_replace('@', '&#64;', (string) Html::a(['href' => "mailto:$value"], $value))) : Html::raw('');
};
