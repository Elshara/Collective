<?php
namespace Collective;

/**
 * Shows a formatted text.
 *
 *     (new Field('text', ['type' => 'rich']))->show('<p>Hello</p>')  →  '<div class="prose"><p>Hello</p></div>'
 */
return function (Field $field, mixed $value, ?Thing $thing = null): Html {
    return Html::div(['class' => 'prose'], Html::raw(Markup::shown(is_array($value) ? $value['html'] : (string) $value, $thing)));
};
