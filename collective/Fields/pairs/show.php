<?php
namespace Collective;

/**
 * Shows the names and values.
 *
 *     (new Field('more', ['type' => 'pairs']))->show(['Colour' => 'red'])  →  '<dl class="facts"><div><dt>Colour</dt><dd>red</dd></div></dl>'
 */
return function (Field $field, mixed $value, ?Thing $thing = null): Html {
    $rel = $thing?->kind === 'person' ? ' me' : '';
    return $value ? Html::dl(['class' => 'facts'], array_map(static fn ($name, $text) => Html::div(Html::dt((string) $name), Html::dd(Html::raw(str_replace('noopener">', "noopener$rel\">", Text::links((string) $text))))), array_keys($value), $value)) : Html::raw('');
};
