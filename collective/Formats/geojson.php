<?php
namespace Collective;

/** Places for maps. */
return ['title' => 'Map (GeoJSON)', 'about' => 'Places for map programs', 'icon' => 'map', 'ending' => 'geojson', 'type' => 'application/geo+json; charset=utf-8', 'for' => ['feed', 'idea', 'export'], 'order' => 30, 'view' => ['where' => [['spot', 'filled']], 'size' => 500],
    'begin' => static fn (array $about): string => '{"type":"FeatureCollection","features":[',
    'item' => static function (Idea $idea, array $about): string {
        if (! isset($idea->spot['latitude'], $idea->spot['longitude'])) { return ''; }
        return ($about['n'] ?? 0 ? ',' : '') . Format::json(['type' => 'Feature', 'id' => $idea->id, 'geometry' => ['type' => 'Point', 'coordinates' => [(float) $idea->spot['longitude'], (float) $idea->spot['latitude']]], 'properties' => array_filter(['name' => $idea->headline(), 'address' => (string) ($idea->spot['address'] ?? ''), 'description' => Text::excerpt($idea->text, 300), 'url' => $idea->url(true), 'kind' => $idea->kind])]) . "\n";
    },
    'end' => static fn (array $about): string => ']}'];
