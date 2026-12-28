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
    $ruling = Step::$open ? '*' : 'person, place, parent, root, circle, around, gate, audience, state, published, picture, ' . ($idea instanceof Space ? 'data' : '\'\' AS data');
    $was = $isNew ? null : Db::row("SELECT $ruling FROM {idea} WHERE id = ?", [$idea->id]);
    // A program puts nothing where its key does not reach, whatever the action is
    if (Pass::current() && ($isNew || (int) $was['place'] !== $idea->place) && in_array($idea->word()->group, ['content', 'moment', 'building', 'people'], true) && ! Pass::reaches(Person::current(), $idea)) { throw new Problem(t('This key is not made for that. {limits}', ['limits' => Pass::current()->told()]), 'place', 403); }
    if ($was && Step::$open) { Step::changes($idea, $was); }
    Db::transaction(static function () use ($idea, $isNew) {
        $row = $idea->row();
        unset($row['id']);
        if (! $isNew) { $row = array_diff_key($row, array_flip(Idea::COUNTS)); }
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
    if ($isNew && Step::$open) { Step::makes($idea); }
    if (in_array($idea->kind, Words::KINDS, true)) { Words::forget(); }
    Idea::involve($idea);
    if ($idea->kind === 'person' || $idea->word()->attaches) { Person::forgetRoles(); } // it may be open to others now
    $is = $idea->row();
    if ($was) {
        $hasChanged = $idea instanceof Space && (json_decode((string) $was['data'], true)['contents'] ?? null) !== $idea->contents;
        if ((int) $was['parent'] !== $idea->parent || (int) $was['root'] !== $idea->root) { $idea->reroot(); $hasChanged = true; }
        foreach (['person', 'place', 'circle', 'around', 'gate', 'audience', 'state'] as $name) { $hasChanged = $hasChanged || (string) $was[$name] !== (string) $is[$name]; }
        if ($hasChanged) { Idea::spread($idea); }
        $hasMoved = (int) $was['root'] !== $idea->root;
        if ($hasMoved && ($root = Idea::get($idea->root))) { Idea::spread($root); } // what was said about it follows that conversation now
        // An answer or a share that can be seen, or not any more, counts there
        if ($hasMoved || (int) $was['parent'] !== $idea->parent || $was['state'] !== $idea->state) {
            foreach (array_unique(array_filter([(int) $was['parent'], (int) $was['root'], $idea->parent, $idea->root, (int) $idea->shared])) as $id) { Idea::get($id)?->recount(); }
        }
    }
    if ($was && (int) $was['published'] !== $idea->published) { $idea->recount(); } // it ranks by its date
    // What stands on a page is found with the page
    if ($idea->word()->isPiece) { foreach (array_unique([(int) ($was['place'] ?? 0), $idea->place]) as $id) { if ($id && ($holder = Idea::get($id))) { Idea::index($holder); } } }
    // What shows the first picture in it may have another one now
    $looks = array_flip(['place', 'state', 'picture', 'audience', 'gate']);
    if (! $idea->parent && ($isNew ? $idea->place && $idea->picture !== '' : array_diff_assoc(array_map('strval', array_intersect_key($is, $looks)), array_map('strval', array_intersect_key($was, $looks))))) {
        foreach (array_unique([(int) ($was['place'] ?? 0), $idea->place, ...($isNew ? [] : Link::sources($idea->id, 'holds'))]) as $id) { if ($id) { Idea::get($id)?->repaint(); } }
    }
    return $idea;
};
