<?php
namespace Collective;

/**
 * Joins words the way people say them one after the other.
 *
 *     Text::together(['tea', 'cake', 'songs'])  →  'tea, cake and songs'
 *     [Text::together(['tea']), Text::together([])]  →  ['tea', '']
 *     Text::together(['tea', 'cake'], t('or'))  →  'tea or cake'
 */
return fn (array $words, string $last = ''): string => count($words) < 2 ? (string) (array_values($words)[0] ?? '') : implode(', ', array_slice($words, 0, -1)) . ' ' . ($last === '' ? t('and') : $last) . ' ' . end($words);
