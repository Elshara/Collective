<?php
namespace Collective;

/**
 * Finds out which web server this is.
 *
 *     [Server::here('Apache/2.4.58 (Ubuntu)')->name, Server::here('LiteSpeed')->name, Server::here('nginx/1.24')->name, Server::here('Other')->name]  →  ['apache', 'litespeed', 'nginx', 'any']
 */
return function (?string $software = null): Word {
    $software ??= (string) ($_SERVER['SERVER_SOFTWARE'] ?? '');
    $words = Servers::all();
    uasort($words, static fn ($a, $b) => $a->order <=> $b->order);
    foreach ($words as $word) { if ($word->fits($software)) { return $word; } }
    return Servers::get('any');
};
