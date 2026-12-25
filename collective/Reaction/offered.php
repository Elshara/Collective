<?php
namespace Collective;

/**
 * Returns the reactions that people can choose from.
 *
 *     Reaction::offered()[0]  →  '❤️'
 *     Setting::set('reactions', '🌹 🐌');
 *     Reaction::offered()  →  ['❤️', '🌹', '🐌']
 */
return function (): array {
    $chosen = preg_split('/\s+/u', trim((string) Setting::get('reactions')), -1, PREG_SPLIT_NO_EMPTY);
    return array_values(array_unique(['❤️', ...array_filter($chosen, static fn ($one) => mb_strlen($one) <= 12)]));
};
