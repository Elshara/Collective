<?php
namespace Collective;

/** Places for Google Earth and other map programs. */
return ['title' => 'Map (KML)', 'about' => 'Places for Google Earth and Google Maps', 'icon' => 'map', 'ending' => 'kml', 'type' => 'application/vnd.google-earth.kml+xml; charset=utf-8', 'for' => ['feed', 'idea', 'export'], 'order' => 31, 'isFile' => true, 'view' => ['where' => [['spot', 'filled']], 'size' => 500],
    'begin' => static fn (array $about): string => '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<kml xmlns="http://www.opengis.net/kml/2.2"><Document>' . Format::xml('name', $about['title'] ?? ''),
    'item' => static function (Idea $idea, array $about): string {
        if (! isset($idea->spot['latitude'], $idea->spot['longitude'])) { return ''; }
        $x = Format::named('xml');
        return $x('Placemark', [$x('name', $idea->headline()), $x('address', (string) ($idea->spot['address'] ?? '')), $x('description', $idea->abroad() . '<p><a href="' . htmlspecialchars($idea->url(true)) . '">' . htmlspecialchars($idea->headline()) . '</a></p>'), $x('Point', [$x('coordinates', $idea->spot['longitude'] . ',' . $idea->spot['latitude'])])], ['id' => "idea-$idea->id"]) . "\n";
    },
    'end' => static fn (array $about): string => "</Document></kml>\n"];
