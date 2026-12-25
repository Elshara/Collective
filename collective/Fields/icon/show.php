<?php
namespace Collective;

/**
 * Shows the icon.
 *
 *     str_contains((new Field('icon', ['type' => 'icon']))->show('calendar'), '#calendar')  →  true
 */
return function (Field $field, mixed $value, ?Thing $thing = null): Html {
    return $value ? Icon::show((string) $value) : Html::raw('');
};
