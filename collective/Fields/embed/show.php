<?php
namespace Collective;

/**
 * Shows the player of the other website, or a link if it does not offer one.
 *
 *     $field = new Field('embed', ['type' => 'embed']);
 *     str_contains($field->show('https://www.youtube.com/watch?v=dQw4w9WgXcQ'), '<iframe')  →  true
 *     str_contains($field->show('https://example.com/a'), '<iframe')  →  false
 */
return function (Field $field, mixed $value, ?Thing $thing = null): Html {
    if (! is_string($value) || $value === '') { return Html::raw(''); }
    if ($value[0] === '<') { return Html::raw(Embed::fromCode($value)?->html() ?? ''); }
    $embed = Embed::fromUrl($value);
    return $embed ? Html::raw($embed->html($thing ? $thing->headline() : '')) : (Fields::get('web')->part('show'))($field, $value, $thing);
};
