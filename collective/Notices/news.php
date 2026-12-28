<?php
namespace Collective;

return ['title' => 'News from people, spaces and tags with a bell', 'icon' => 'bell-ring', 'order' => 10, 'on' => ['publish', 'release', 'approve'], 'joins' => true, 'about' => 'self',
    'to' => static function (Idea $idea): array {
        if ($idea->state !== 'public' || $idea->parent || $idea->word()->isPiece || $idea->place && Idea::get($idea->place)?->kind === 'page') { return []; } // parts of a page are no news of their own
        $sources = [$idea->person];
        if ($idea->place) { $sources[] = $idea->place; }
        foreach ($idea->tags() as $tag) { if ($of = Idea::called('tag', mb_strtolower($tag))) { $sources[] = $of->id; } }
        return Db::column('SELECT DISTINCT source FROM {link} WHERE relation = \'hears\' AND target IN (' . Db::marks($sources) . ') LIMIT 20000', $sources);
    },
    'text' => 'New from {actor}: {idea}'];
