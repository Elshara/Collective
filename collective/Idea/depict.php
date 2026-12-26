<?php
namespace Collective;

/**
 * Finds the picture that stands for an idea: the one that somebody has chosen for it, or else the first one of its files, of
 * its video or in its text. An album, a folder and the like take the first one in them that everybody may see who sees the
 * album.
 *
 *     make('photo', ['image' => ['id' => 5, 'url' => '/files/abc/rose.jpg', 'type' => 'image/jpeg']])->depict()  →  '/files/abc/rose.jpg'
 *     make('post', ['text' => '<p>Look:</p><img src="/files/x/a.png" alt="">'])->depict()  →  '/files/x/a.png'
 *     $picture = static fn (string $name) => ['image' => ['url' => "/files/$name.png", 'type' => 'image/png']];
 *     $album = make('album', [], ada()); make('photo', ['place' => $album->id, 'audience' => 'me'] + $picture('secret'), ada()); make('photo', ['place' => $album->id] + $picture('first'), ada()); make('photo', ['place' => $album->id] + $picture('second'), ada());
 *     $album->depict()  →  '/files/first.png'
 *     $album->cover = ['url' => '/files/cover.png', 'type' => 'image/png'];
 *     $album->depict()  →  '/files/cover.png'
 */
return function (Idea $idea): string {
    $picture = '';
    foreach (Field::all($idea->kind) as $name => $field) {
        $value = $idea->data[$name] ?? null;
        if (! is_array($value) || ! $value || $picture !== '' && ! $field->main || ! $field->type()->is('files')) { continue; }
        foreach (File::list($value) as $file) {
            $shows = str_starts_with((string) ($file['type'] ?? ''), 'image/') ? (string) $file['url'] : (string) ($file['poster'] ?? '');
            if ($shows === '') { continue; }
            if ($field->main) { return $shows; }
            $picture = $shows;
            break;
        }
    }
    if ($picture === '') { $picture = Markup::picture($idea->player()?->html() ?? $idea->text); }
    if ($picture !== '' || ! $idea->id || ! $idea->word()->attaches) { return $picture; }
    // What follows the album is seen by the same people. What it points to has its own rules, so it must be open to everybody
    $isFit = 't.parent = 0 AND t.picture <> \'\' AND NOT EXISTS (SELECT 1 FROM {idea_value} w WHERE w.idea = t.id AND w.field = \'warning\')';
    $first = Db::row("SELECT t.picture, COALESCE(p.number, t.created) AS turn FROM {idea} t LEFT JOIN {idea_value} p ON p.idea = t.id AND p.field = 'position' AND p.position = 0 WHERE t.place = ? AND t.state IN ('public', 'away') AND (t.gate <> 0 OR t.audience = 'everyone') AND $isFit ORDER BY turn, t.id LIMIT 1", [$idea->id]);
    $far = Db::row("SELECT t.picture, COALESCE(l.number, l.created) AS turn FROM {link} l JOIN {idea} t ON t.id = l.target WHERE l.source = ? AND l.relation = 'holds' AND t.state = 'public' AND t.audience = 'everyone' AND $isFit ORDER BY turn, t.id LIMIT 1", [$idea->id]);
    return (string) (! $first || $far && (float) $far['turn'] < (float) $first['turn'] ? $far['picture'] ?? '' : $first['picture']);
};
