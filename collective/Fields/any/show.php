<?php
namespace Collective;

/**
 * Shows the value as text.
 *
 *     (new Field('city', []))->show('Rome & more')  →  'Rome &amp; more'
 */
return function (Field $field, mixed $value, ?Thing $thing = null): Html {
    return Html::join([$field->text($value)]);
};
