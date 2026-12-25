<?php
namespace Collective;

return ['title' => 'News from people, spaces and tags with a bell', 'icon' => 'bell-ring', 'order' => 10, 'on' => ['publish', 'release', 'approve'], 'joins' => true, 'about' => 'self',
    'to' => static function (Thing $thing): array {
        if ($thing->state !== 'public' || $thing->parent) { return []; }
        $sources = [$thing->person];
        if ($thing->place) { $sources[] = $thing->place; }
        foreach ($thing->tags() as $tag) { if ($of = Thing::called('tag', mb_strtolower($tag))) { $sources[] = $of->id; } }
        return Db::column('SELECT DISTINCT source FROM {link} WHERE relation = \'hears\' AND target IN (' . Db::marks($sources) . ') LIMIT 20000', $sources);
    },
    'text' => 'New from {actor}: {thing}'];
