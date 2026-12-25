<?php
namespace Collective;

/**
 * Shows the code as it was typed.
 *
 *     (new Field('example', ['type' => 'code']))->show("a < b\n  c")  →  "<pre><code>a &lt; b\n  c</code></pre>"
 */
return function (Field $field, mixed $value, ?Thing $thing = null): Html {
    return $value ? Html::pre(Html::code((string) $value)) : Html::raw('');
};
