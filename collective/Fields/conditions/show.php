<?php
namespace Collective;

/**
 * Shows conditions as a sentence.
 *
 *     (string) (new Field('where', ['type' => 'conditions', 'among' => ['deal' => 'Offer']]))->show([['deal', 'is', 'sell']])  →  '<span>Offer is “sell”</span>'
 */
return function (Field $field, mixed $value, ?Idea $idea = null): Html {
    return Html::span($field->text($value));
};
