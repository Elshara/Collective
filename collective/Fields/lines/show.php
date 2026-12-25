<?php
namespace Collective;

/**
 * Shows a list.
 *
 *     (new Field('steps', ['type' => 'lines']))->show(['one', 'two'])  →  '<ul><li>one</li><li>two</li></ul>'
 */
return function (Field $field, mixed $value, ?Thing $thing = null): Html {
    return $value ? Html::ul(array_map(static fn ($line) => Html::li(Html::raw(Text::links((string) $line))), (array) $value)) : Html::raw('');
};
