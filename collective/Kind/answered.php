<?php
namespace Collective;

/**
 * Returns the questions of a format that somebody has answered already, by their names.
 *
 *     Db::exec('DELETE FROM {idea} WHERE kind = ?', ['photo']);
 *     Kind::answered('photo')  →  []
 *     make('photo', ['title' => '', 'text' => 'Fog', 'camera' => 'An old one']);
 *     [in_array('text', Kind::answered('photo'), true), in_array('spot', Kind::answered('photo'), true)]  →  [true, false]
 */
return function (string $kind): array {
    $isAnswered = static fn (string $name): bool => (bool) (is_string(Idea::COLUMNS[$name] ?? null)
        ? Db::value("SELECT 1 FROM {idea} WHERE kind = ? AND $name <> '' LIMIT 1", [$kind])
        : Db::value('SELECT 1 FROM {idea} WHERE kind = ? AND data LIKE ? LIMIT 1', [$kind, "%\"$name\":%"]));
    return array_values(array_filter(array_keys(Field::asked($kind)), $isAnswered));
};
