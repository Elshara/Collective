<?php
namespace Collective;

/** What was only for a while ends: stories can be seen by their author alone, and people who were suspended until today are back. */
return ['title' => 'Ends what was only for a while', 'every' => 600, 'do' => static function (array $data): void {
    $now = (int) ($data['now'] ?? time());
    $kinds = array_keys(array_filter(Kinds::all(), static fn ($kind) => (bool) $kind->lasts));
    foreach ($kinds ? Db::column('SELECT id FROM {thing} WHERE kind IN (' . Db::marks($kinds) . ') AND state = \'public\' AND audience <> \'me\' AND ends > 0 AND ends <= ? LIMIT 500', [...$kinds, $now]) : [] as $id) {
        $story = Thing::get((int) $id);
        $story->audience = 'me';
        $story->save();
    }
    foreach (Db::column('SELECT id FROM {thing} WHERE kind = \'person\' AND state = \'hidden\' LIMIT 2000') as $id) {
        $person = Thing::get((int) $id);
        if ($person->until && (int) $person->until <= $now) { Actions::get('readmit')->do($person, [], Person::guest(), new Outcome(Actions::get('readmit'))); }
    }
}];
