<?php
namespace Collective;

/**
 * Shows the lines, with links and mentions that can be clicked.
 *
 *     (new Field('note', ['type' => 'plain']))->show("one\ntwo\n\nthree")  →  '<p>one<br>two</p><p>three</p>'
 */
return function (Field $field, mixed $value, ?Thing $thing = null): Html {
    return Html::raw(Text::paragraphs((string) $value));
};
