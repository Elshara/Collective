<?php
namespace Collective;

/**
 * Keeps a thing: writes its row, and the copies of its values that are needed for filtering, sorting and searching.
 *
 *     $post = Thing::make('post', ['title' => 'Roses', 'tags' => ['garden']]);
 *     $post->save()->id > 0  →  true
 *     Db::value('SELECT text FROM {thing_value} WHERE thing = ? AND field = ?', [$post->id, 'tags'])  →  'garden'
 *     $post->title = 'Tulips';
 *     $post->save()->revision  →  2
 *     Db::value('SELECT title FROM {thing} WHERE id = ?', [$post->id])  →  'Tulips'
 */
return function (Thing $thing): Thing {
    $now = time();
    $isNew = ! $thing->id;
    if (! $thing->created) { $thing->created = $now; }
    if (! $thing->published && in_array($thing->state, ['public', 'waiting'], true)) { $thing->published = $now; }
    if (! $thing->active) { $thing->active = $thing->published ?: $now; }
    $thing->changed = $now;
    $thing->title = mb_substr(preg_replace('/\s+/u', ' ', trim($thing->title)) ?? '', 0, 250);
    $thing->name = mb_substr($thing->name, 0, 190);
    $thing->revision = $thing->revision + 1;
    Thing::derive($thing);
    Thing::place($thing);
    if ($thing->score === null) { $thing->score = Thing::score($thing); }
    Db::transaction(static function () use ($thing, $isNew) {
        $row = $thing->row();
        unset($row['id']);
        $row['data'] = json_encode((object) $thing->data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($isNew) { $thing->id = (int) Db::insert('thing', ($thing->wish ? ['id' => $thing->wish] : []) + $row) ?: (int) $thing->wish; }
        else { Db::update('thing', $row, ['id' => $thing->id]); }
        // Whoever makes a person makes it for that person
        if ($thing->kind === 'person' && $thing->person !== $thing->id) { $thing->person = $thing->id; Db::update('thing', ['person' => $thing->id], ['id' => $thing->id]); }
        Thing::index($thing);
    });
    Thing::known($thing->id, $thing);
    if (in_array($thing->kind, Words::KINDS, true)) { Words::forget(); }
    if ($thing->kind === 'person') { Person::forgetRoles(); }
    return $thing;
};
