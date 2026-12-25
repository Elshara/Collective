<?php
namespace Collective;

/**
 * Shows the address, with a link to a map.
 *
 *     (new Field('spot', ['type' => 'spot']))->show(['address' => 'Rome'])  →  '<a href="https://www.openstreetmap.org/search?query=Rome" rel="noopener nofollow" class="spot">Rome</a>'
 */
return function (Field $field, mixed $value, ?Thing $thing = null): Html {
    if (! is_array($value)) { return Html::raw(''); }
    $isExact = isset($value['latitude'], $value['longitude']);
    return Html::a(['href' => 'https://www.openstreetmap.org/' . ($isExact ? "?mlat={$value['latitude']}&mlon={$value['longitude']}#map=16/{$value['latitude']}/{$value['longitude']}" : 'search?query=' . rawurlencode($value['address'] ?? '')), 'rel' => 'noopener nofollow', 'class' => 'spot'],
        $value['address'] ?? t('On the map'));
};
