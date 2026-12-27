<?php
namespace Collective;

/**
 * Returns what somebody has chosen as the usual way of a list, or else what the network has: ['sort' => 'best', ...].
 *
 *     Person::current(ada()); ada()->usual = ['/photos' => ['display' => 'table']]; Setting::set('usual', ['/photos' => ['sort' => 'best'], '/posts' => ['sort' => 'best']]);
 *     [View::usual('/photos'), View::usual('/posts'), View::usual('/events')]  →  [['display' => 'table'], ['sort' => 'best'], []]
 */
return function (string $path): array {
    $path = '/' . trim($path, '/');
    return (array) (((array) Person::current()->usual)[$path] ?? ((array) Setting::get('usual', []))[$path] ?? []);
};
