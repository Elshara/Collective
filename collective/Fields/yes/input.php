<?php
namespace Collective;

/**
 * A box to tick.
 *
 *     (new Field('remote', ['type' => 'yes', 'title' => 'From home']))->input(true, 'remote')  →  '<input type="hidden" name="remote" value=""><label class="tick"><input type="checkbox" value="1" checked> From home</label>'
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    unset($attributes['required']);
    return Html::join([Html::input(['type' => 'hidden', 'name' => $name, 'value' => '']), Html::label(['class' => 'tick'], Html::input($attributes, ['type' => 'checkbox', 'value' => '1', 'checked' => (bool) $value]), ' ', t((string) $field->title))]);
};
