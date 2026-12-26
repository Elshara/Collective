<?php
namespace Collective;
return ['title' => 'Map', 'icon' => 'map', 'group' => 'media', 'order' => 7, 'about' => 'Shows a place on OpenStreetMap', 'words' => 'place location address route', 'is' => 'iframe.embed[src*="openstreetmap.org"]',
    'fields' => ['spot' => ['title' => 'Place', 'type' => 'spot', 'required' => true], 'zoom' => ['title' => 'How much can be seen?', 'type' => 'choice', 'required' => true, 'default' => 'street', 'options' => ['street' => 'A few streets', 'town' => 'A town', 'region' => 'A region', 'country' => 'A country']]],
    'make' => static function (array $values): Html {
        $spot = (array) $values['spot'];
        [$lat, $lon, $name] = [$spot['latitude'] ?? null, $spot['longitude'] ?? null, (string) ($spot['address'] ?? '')];
        if (! is_numeric($lat) || ! is_numeric($lon)) { return Html::p(Html::a(['class' => 'card', 'href' => 'https://www.openstreetmap.org/search?query=' . rawurlencode($name)], $name)); }
        $wide = ['street' => 0.006, 'town' => 0.06, 'region' => 0.8, 'country' => 6][$values['zoom']];
        $box = implode(',', array_map(static fn ($n) => rtrim(rtrim(number_format($n, 5, '.', ''), '0'), '.'), [$lon - $wide, $lat - $wide * 0.6, $lon + $wide, $lat + $wide * 0.6]));
        return Html::iframe(['class' => 'embed', 'src' => "https://www.openstreetmap.org/export/embed.html?bbox=$box&layer=mapnik&marker=" . round((float) $lat, 5) . ',' . round((float) $lon, 5), 'title' => t('Map: {place}', ['place' => $name ?: "$lat, $lon"]), 'width' => 800, 'height' => 450, 'loading' => 'lazy']);
    }];
