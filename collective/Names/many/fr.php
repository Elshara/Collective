<?php
namespace Collective;

/**
 * Makes the plural of a French name.
 *
 *     array_map(static fn ($one) => (Names::get('many')->part('fr'))(['one' => $one]), ['photo', 'lieu', 'journal', 'tableau', 'avis', 'offre d’emploi'])  →  ['photos', 'lieux', 'journaux', 'tableaux', 'avis', 'offres d’emploi']
 */
return function (array $names): string {
    [$head, $rest] = preg_split('/(?= (?:de|d’|d\'|du|des|à|au|aux|en|pour|avec|par|sur)(?:\b|(?<=[’\'])))/u', (string) ($names['one'] ?? ''), 2) + ['', ''];
    $many = match (true) {
        (bool) preg_match('/[sxz]$/u', $head) => $head,
        (bool) preg_match('/(?:au|eu)$/u', $head) => $head . 'x',
        (bool) preg_match('/al$/u', $head) => mb_substr($head, 0, -1) . 'ux',
        default => $head . 's',
    };
    return $many . $rest;
};
