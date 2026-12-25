<?php
namespace Collective;

/**
 * Shows a sample of the colour.
 *
 *     (new Field('colour', ['type' => 'colour']))->show('#ff0000')  →  '<span class="swatch" style="background:#ff0000"></span> #ff0000'
 */
return function (Field $field, mixed $value, ?Thing $thing = null): Html {
    return is_string($value) && preg_match('/^#[0-9a-f]{6}$/iD', $value) ? Html::join([Html::span(['class' => 'swatch', 'style' => "background:$value"]), ' ', $value]) : Html::raw('');
};
