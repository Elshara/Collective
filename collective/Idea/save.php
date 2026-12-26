<?php
namespace Collective;

/**
 * Keeps an idea: writes its row, and the copies of its values that are needed for filtering, sorting and searching. What is
 * in it follows, see spread.php.
 *
 *     $post = Idea::make('post', ['title' => 'Roses', 'tags' => ['garden']]);
 *     $post->save()->id > 0  →  true
 *     Db::value('SELECT text FROM {idea_value} WHERE idea = ? AND field = ?', [$post->id, 'tags'])  →  'garden'
 *     $post->title = 'Tulips';
 *     $post->save()->revision  →  2
 *     Db::value('SELECT title FROM {idea} WHERE id = ?', [$post->id])  →  'Tulips'
 *     make('post', ['published' => time() + 9999])->state  →  'scheduled'
 *     $space = make('space');
 *     $space->around === $space->id  →  true
 *
 * An album shows the first picture that is in it:
 *
 *     $album = make('album', [], ada()); $photo = make('photo', ['place' => $album->id, 'image' => ['url' => '/files/a/b.png', 'type' => 'image/png']], ada());
 *     $album->picture  →  '/files/a/b.png'
 *     $photo->place = 0; $photo->save();
 *     $album->picture  →  ''
 */
return function (Idea $idea): Idea {
    $now = time();
    $isNew = ! $idea->id;
    if (! $idea->created) { $idea->created = $now; }
    if (! $idea->published && in_array($idea->state, ['public', 'waiting', 'away'], true)) { $idea->published = $now; }
    if ($idea->state === 'public' && $idea->published > $now + 60) { $idea->state = 'scheduled'; } // nobody sees it before
    if (! $idea->active) { $idea->active = $idea->published ?: $now; }
    $idea->changed = $now;
    $idea->title = mb_substr(preg_replace('/\s+/u', ' ', trim($idea->title)) ?? '', 0, 250);
    $idea->name = mb_substr($idea->name, 0, 190);
    $idea->revision = $idea->revision + 1;
    Idea::derive($idea);
    Idea::place($idea);
    if ($idea->score === null) { $idea->score = Idea::score($idea); }
    // What depends on it, to see whether that has changed
    $ruling = $idea instanceof Space ? 'data' : '\'\' AS data';
    $was = $isNew ? null : Db::row("SELECT person, place, circle, around, gate, audience, state, picture, $ruling FROM {idea} WHERE id = ?", [$idea->id]);
    Db::transaction(static function () use ($idea, $isNew) {
        $row = $idea->row();
        unset($row['id']);
        $row['data'] = json_encode((object) $idea->data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($isNew) { $idea->id = (int) Db::insert('idea', ($idea->wish ? ['id' => $idea->wish] : []) + $row) ?: (int) $idea->wish; }
        else { Db::update('idea', $row, ['id' => $idea->id]); }
        // Whoever makes a person makes it for that person; a space is around itself
        if ($idea->kind === 'person' && $idea->person !== $idea->id) { $idea->person = $idea->circle = $idea->id; Db::update('idea', ['person' => $idea->id, 'circle' => $idea->id], ['id' => $idea->id]); }
        if ($idea instanceof Space && $idea->around !== $idea->id) { $idea->around = $idea->id; Db::update('idea', ['around' => $idea->id], ['id' => $idea->id]); }
        Idea::index($idea);
    });
    Idea::known($idea->id, $idea);
    Idea::$tallies = [];
    if (in_array($idea->kind, Words::KINDS, true)) { Words::forget(); }
    Idea::involve($idea);
    if ($idea->kind === 'person' || $idea->word()->attaches) { Person::forgetRoles(); } // it may be open to others now
    $is = $idea->row();
    if ($was) {
        $hasChanged = $idea instanceof Space && (json_decode((string) $was['data'], true)['contents'] ?? null) !== $idea->contents;
        foreach (['person', 'place', 'circle', 'around', 'gate', 'audience', 'state'] as $name) { $hasChanged = $hasChanged || (string) $was[$name] !== (string) $is[$name]; }
        if ($hasChanged) { Idea::spread($idea); }
    }
    // What shows the first picture in it may have another one now
    $looks = array_flip(['place', 'state', 'picture', 'audience', 'gate']);
    if (! $idea->parent && ($isNew ? $idea->place && $idea->picture !== '' : array_diff_assoc(array_map('strval', array_intersect_key($is, $looks)), array_map('strval', array_intersect_key($was, $looks))))) {
        foreach (array_unique([(int) ($was['place'] ?? 0), $idea->place, ...($isNew ? [] : Link::sources($idea->id, 'holds'))]) as $id) { if ($id) { Idea::get($id)?->repaint(); } }
    }
    return $idea;
};
