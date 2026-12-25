<?php
namespace Collective;

/**
 * Returns the address of a list with other choices; null takes one back.
 *
 *     (new View([], ['sort' => 'best', 'page' => '3'], '/photos'))->address(['sort' => 'newest'])  →  '/photos?sort=newest'
 *     (new View([], ['sort' => 'best'], '/photos'))->address(['page' => 2])  →  '/photos?sort=best&page=2'
 *     (new View([], [], '/photos?tab=mine'))->address(['page' => 2])  →  '/photos?tab=mine&page=2'
 */
return function (View $view, array $changes = []): string {
    $chosen = array_filter($changes + array_diff_key($view->chosen, ['page' => 0]), static fn ($value) => $value !== null && $value !== '' && $value !== []);
    $order = array_flip(['tab', 'words', 'kinds', 'where', 'states', 'sort', 'turn', 'group', 'display', 'size', 'page']);
    uksort($chosen, static fn ($a, $b) => ($order[$a] ?? 50) <=> ($order[$b] ?? 50));
    return $view->path . ($chosen ? (str_contains($view->path, '?') ? '&' : '?') . http_build_query($chosen, '', '&') : '');
};
