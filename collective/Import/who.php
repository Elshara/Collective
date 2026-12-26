<?php
namespace Collective;

/**
 * Returns the word by which somebody is known in an import.
 *
 *     [Import::who(['name' => 'Ada', 'email' => 'ada@x.example']), Import::who(['title' => 'Ada L.', 'email' => 'ADA@x.example']), Import::who(['title' => 'Ada L.']), Import::who(null)]  →  ['ada', 'ada@x.example', 'ada l.', '']
 */
return static function (?array $person): string {
    foreach (['name', 'email', 'id', 'title'] as $fact) { if (is_scalar($person[$fact] ?? null) && trim((string) $person[$fact]) !== '') { return mb_strtolower(trim((string) $person[$fact])); } }
    return '';
};
