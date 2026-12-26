<?php
namespace Collective;

/**
 * Keeps a thing: writes its row, and the copies of its values that are needed for filtering, sorting and searching. What is
 * in it follows, see spread.php.
 *
 *     $post = Thing::make('post', ['title' => 'Roses', 'tags' => ['garden']]);
 *     $post->save()->id > 0  →  true
 *     Db::value('SELECT text FROM {thing_value} WHERE thing = ? AND field = ?', [$post->id, 'tags'])  →  'garden'
 *     $post->title = 'Tulips';
 *     $post->save()->revision  →  2
 *     Db::value('SELECT title FROM {thing} WHERE id = ?', [$post->id])  →  'Tulips'
 *     make('post', ['published' => time() + 9999])->state  →  'scheduled'
 *     $space = make('space');
 *     $space->around === $space->id  →  true
 */
return function (Thing $thing): Thing {
    $now = time();
    $isNew = ! $thing->id;
    if (! $thing->created) { $thing->created = $now; }
    if (! $thing->published && in_array($thing->state, ['public', 'waiting', 'away'], true)) { $thing->published = $now; }
    if ($thing->state === 'public' && $thing->published > $now + 60) { $thing->state = 'scheduled'; } // nobody sees it before
    if (! $thing->active) { $thing->active = $thing->published ?: $now; }
    $thing->changed = $now;
    $thing->title = mb_substr(preg_replace('/\s+/u', ' ', trim($thing->title)) ?? '', 0, 250);
    $thing->name = mb_substr($thing->name, 0, 190);
    $thing->revision = $thing->revision + 1;
    Thing::derive($thing);
    Thing::place($thing);
    if ($thing->score === null) { $thing->score = Thing::score($thing); }
    // What depends on it, to see whether that has changed
    $ruling = $thing instanceof Space ? 'data' : '\'\' AS data';
    $was = $isNew ? null : Db::row("SELECT person, place, circle, around, gate, audience, state, $ruling FROM {thing} WHERE id = ?", [$thing->id]);
    Db::transaction(static function () use ($thing, $isNew) {
        $row = $thing->row();
        unset($row['id']);
        $row['data'] = json_encode((object) $thing->data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($isNew) { $thing->id = (int) Db::insert('thing', ($thing->wish ? ['id' => $thing->wish] : []) + $row) ?: (int) $thing->wish; }
        else { Db::update('thing', $row, ['id' => $thing->id]); }
        // Whoever makes a person makes it for that person; a space is around itself
        if ($thing->kind === 'person' && $thing->person !== $thing->id) { $thing->person = $thing->circle = $thing->id; Db::update('thing', ['person' => $thing->id, 'circle' => $thing->id], ['id' => $thing->id]); }
        if ($thing instanceof Space && $thing->around !== $thing->id) { $thing->around = $thing->id; Db::update('thing', ['around' => $thing->id], ['id' => $thing->id]); }
        Thing::index($thing);
    });
    Thing::known($thing->id, $thing);
    Thing::$tallies = [];
    if (in_array($thing->kind, Words::KINDS, true)) { Words::forget(); }
    if ($thing->kind === 'person') { Person::forgetRoles(); }
    if ($was) {
        $is = $thing->row();
        $hasChanged = $thing instanceof Space && (json_decode((string) $was['data'], true)['contents'] ?? null) !== $thing->contents;
        foreach (['person', 'place', 'circle', 'around', 'gate', 'audience', 'state'] as $name) { $hasChanged = $hasChanged || (string) $was[$name] !== (string) $is[$name]; }
        if ($hasChanged) { Thing::spread($thing); }
    }
    return $thing;
};
