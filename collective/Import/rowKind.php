<?php
namespace Collective;

/**
 * Returns what is in the lines of a table: what somebody has just chosen, or the last time, or else articles.
 *
 *     Person::current(ada());
 *     [Import::rowKind(make('import'), ['kind' => 'event']), Import::rowKind(make('import', ['options' => ['kind' => 'photo']]), []), Import::rowKind(make('import'), ['kind' => 'person'])]  →  ['event', 'photo', 'article']
 */
return static function (Import $import, array $values): string {
    $kinds = Import::kinds(Person::current());
    foreach ([$values['kind'] ?? null, $import->options['kind'] ?? null, 'article', 'post'] as $kind) { if (is_string($kind) && isset($kinds[$kind])) { return $kind; } }
    return (string) array_key_first($kinds);
};
