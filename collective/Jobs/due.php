<?php
namespace Collective;

/** Whoever wants to do something is reminded a day before it should be done. If nobody has been named, it is the author. */
return ['title' => 'Reminds people of what they want to do', 'every' => 1800, 'do' => static function (array $data): void {
    $now = (int) ($data['now'] ?? time());
    $kinds = array_keys(array_filter(Kinds::all(), static fn ($kind) => Kind::tick($kind)?->tick === true));
    foreach ($kinds ? Db::column('SELECT id FROM {idea} WHERE kind IN (' . Db::marks($kinds) . ') AND state = \'public\' AND ends > ? AND ends <= ? ORDER BY ends LIMIT 500', [...$kinds, $now, $now + 86400]) : [] as $id) {
        $idea = Idea::get((int) $id);
        if ($idea->isDone() || $idea->reminded === "$idea->ends day") { continue; }
        Idea::keep($idea, 'reminded', "$idea->ends day");
        foreach (Link::sources($idea->id, 'helps') ?: [$idea->person] as $one) { if (($person = Idea::get($one)) instanceof Person) { Notice::send($person, 'due', $idea); } }
    }
}];
