<?php
namespace Collective;

/**
 * Shows "Yes" or "No".
 *
 *     (new Field('remote', ['type' => 'yes']))->show(true)  →  'Yes'
 */
return function (Field $field, mixed $value, ?Idea $idea = null): Html {
    return Html::join([$field->text($value)]);
};
