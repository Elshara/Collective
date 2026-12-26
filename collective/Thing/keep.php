<?php
namespace Collective;

/**
 * Keeps one value without treating it as a change that somebody has made: no new version, no new date, nobody is told.
 *
 *     $photo = make('photo', ['title' => 'A']); $before = $photo->revision;
 *     Thing::keep($photo, 'position', 3)->revision === $before  →  true
 *     (int) Db::value('SELECT number FROM {thing_value} WHERE thing = ? AND field = ?', [$photo->id, 'position'])  →  3
 */
return function (Thing $thing, string $name, mixed $value): Thing {
    $thing->$name = $value;
    if (array_key_exists($name, Thing::COLUMNS)) { Db::update('thing', [$name => $thing->row()[$name]], ['id' => $thing->id]); return $thing; }
    Db::update('thing', ['data' => json_encode((object) $thing->data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)], ['id' => $thing->id]);
    Db::exec('DELETE FROM {thing_value} WHERE thing = ? AND field = ?', [$thing->id, $name]);
    $field = Field::all($thing->kind)[$name] ?? null;
    if ($field && $value !== null) { foreach ($field->index($value) as $n => [$text, $number]) { Db::insert('thing_value', ['thing' => $thing->id, 'field' => $name, 'position' => $n, 'text' => mb_substr((string) $text, 0, 190), 'number' => $number]); } }
    return $thing;
};
