<?php
namespace Collective;

/**
 * Makes the plural of a Spanish name.
 *
 *     array_map(static fn ($one) => (Names::get('many')->part('es'))(['one' => $one]), ['foto', 'canción', 'actividad', 'voz', 'lunes'])  →  ['fotos', 'canciones', 'actividades', 'voces', 'lunes']
 */
return function (array $names): string {
    [$head, $rest] = preg_split('/(?= (?:de|del|para|en|con|por|que)\b)/u', (string) ($names['one'] ?? ''), 2) + ['', ''];
    $many = match (true) {
        (bool) preg_match('/[aeiouáéó]$/u', $head) => $head . 's',
        (bool) preg_match('/z$/u', $head) => mb_substr($head, 0, -1) . 'ces',
        (bool) preg_match('/[áéíóú]n$/u', $head) => strtr(mb_substr($head, 0, -2), []) . strtr(mb_substr($head, -2, 1), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']) . 'nes',
        (bool) preg_match('/[aeiou]s$/u', $head) => $head,
        default => $head . 'es',
    };
    return $many . $rest;
};
