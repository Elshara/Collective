<?php
namespace Collective;

/**
 * A box to tick.
 *
 *     (new Field('done', ['type' => 'done', 'title' => 'Done']))->input(3600, 'done')  →  '<input type="hidden" name="done" value=""><label class="tick"><input type="checkbox" value="1" checked> Done</label>'
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    return Fields::get('yes')->input($field, $value, $name, $attributes);
};
