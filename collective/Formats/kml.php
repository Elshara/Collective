<?php
namespace Collective;

/** Places for Google Earth and other map programs. */
return ['title' => 'Map (KML)', 'about' => 'Places for Google Earth and Google Maps', 'icon' => 'map', 'ending' => 'kml', 'type' => 'application/vnd.google-earth.kml+xml; charset=utf-8', 'for' => ['feed', 'thing', 'export'], 'order' => 31, 'isFile' => true, 'view' => ['where' => [['spot', 'filled']], 'size' => 500],
    'begin' => static fn (array $about): string => '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<kml xmlns="http://www.opengis.net/kml/2.2"><Document>' . Format::xml('name', $about['title'] ?? ''),
    'item' => static function (Thing $thing, array $about): string {
        if (! isset($thing->spot['latitude'], $thing->spot['longitude'])) { return ''; }
        $x = Format::named('xml');
        return $x('Placemark', [$x('name', $thing->headline()), $x('address', (string) ($thing->spot['address'] ?? '')), $x('description', $thing->abroad() . '<p><a href="' . htmlspecialchars($thing->url(true)) . '">' . htmlspecialchars($thing->headline()) . '</a></p>'), $x('Point', [$x('coordinates', $thing->spot['longitude'] . ',' . $thing->spot['latitude'])])], ['id' => "thing-$thing->id"]) . "\n";
    },
    'end' => static fn (array $about): string => "</Document></kml>\n"];
