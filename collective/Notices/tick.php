<?php
namespace Collective;

return ['title' => 'Something I look after gets done', 'icon' => 'circle-check', 'order' => 13, 'on' => 'tick', 'joins' => true, 'push' => false,
    // Told in the name of the project: whoever has made it hears of it, and whoever has made the step or helps with it
    'about' => static fn (Idea $idea): Idea => $idea->belongsTo() ?? $idea,
    'to' => static fn (Idea $idea): array => $idea->isDone() ? [(int) $idea->belongsTo()?->person, $idea->person, ...Link::sources($idea->id, 'helps')] : [],
    'text' => '{actor} has ticked something off: {idea}', 'many' => '{actor} and {others} have ticked something off: {idea}'];
