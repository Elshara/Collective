<?php
namespace Collective;

/** Places for maps. */
return ['title' => 'Map (GeoJSON)', 'about' => 'Places for map programs', 'icon' => 'map', 'ending' => 'geojson', 'type' => 'application/geo+json; charset=utf-8', 'for' => ['feed', 'thing', 'export'], 'order' => 30, 'view' => ['where' => [['spot', 'filled']], 'size' => 500],
    'begin' => static fn (array $about): string => '{"type":"FeatureCollection","features":[',
    'item' => static function (Thing $thing, array $about): string {
        if (! isset($thing->spot['latitude'], $thing->spot['longitude'])) { return ''; }
        return ($about['n'] ?? 0 ? ',' : '') . Format::json(['type' => 'Feature', 'id' => $thing->id, 'geometry' => ['type' => 'Point', 'coordinates' => [(float) $thing->spot['longitude'], (float) $thing->spot['latitude']]], 'properties' => array_filter(['name' => $thing->headline(), 'address' => (string) ($thing->spot['address'] ?? ''), 'description' => Text::excerpt($thing->text, 300), 'url' => $thing->url(true), 'kind' => $thing->kind])]) . "\n";
    },
    'end' => static fn (array $about): string => ']}'];
