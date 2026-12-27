<?php
namespace Collective;

/**
 * Keeps one value without treating it as a change that somebody has made: no new version, no new date, nobody is told.
 *
 *     $photo = make('photo', ['title' => 'A']); $before = $photo->revision;
 *     Idea::keep($photo, 'position', 3)->revision === $before  →  true
 *     (int) Db::value('SELECT number FROM {idea_value} WHERE idea = ? AND field = ?', [$photo->id, 'position'])  →  3
 */
return function (Idea $idea, string $name, mixed $value): Idea {
    if (Step::$open) { Step::changes($idea); }
    $idea->$name = $value;
    if (array_key_exists($name, Idea::COLUMNS)) { Db::update('idea', [$name => $idea->row()[$name]], ['id' => $idea->id]); return $idea; }
    Db::update('idea', ['data' => json_encode((object) $idea->data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)], ['id' => $idea->id]);
    Db::exec('DELETE FROM {idea_value} WHERE idea = ? AND field = ?', [$idea->id, $name]);
    $field = Field::all($idea->kind)[$name] ?? null;
    if ($field && $value !== null) { foreach ($field->index($value) as $n => [$text, $number]) { Db::insert('idea_value', ['idea' => $idea->id, 'field' => $name, 'position' => $n, 'text' => mb_substr((string) $text, 0, 190), 'number' => $number]); } }
    return $idea;
};
