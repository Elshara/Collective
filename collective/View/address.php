<?php
namespace Collective;

/**
 * Returns the address of a list with other choices; null takes one back.
 *
 *     (new View([], ['sort' => 'best', 'page' => '3'], '/photos'))->address(['sort' => 'newest'])  →  '/photos?sort=newest'
 *     (new View([], ['sort' => 'best'], '/photos'))->address(['page' => 2])  →  '/photos?sort=best&page=2'
 *     (new View([], [], '/photos?tab=mine'))->address(['page' => 2])  →  '/photos?tab=mine&page=2'
 *     (new View(['leaf' => 'talk_page'], [], '/photos/5'))->address(['page' => 2])  →  '/photos/5?talk_page=2'
 */
return function (View $view, array $changes = []): string {
    $chosen = array_filter($changes + array_diff_key($view->chosen, ['page' => 0]), static fn ($value) => $value !== null && $value !== '' && $value !== []);
    // What is usual here does not have to stand in the address
    foreach (View::usual((string) strtok($view->path, '?')) as $name => $usual) { if (! array_key_exists($name, $changes) && ($chosen[$name] ?? null) == $usual) { unset($chosen[$name]); } }
    $order = array_flip(['tab', 'words', 'kinds', 'where', 'states', 'sort', 'turn', 'group', 'display', 'size', 'page']);
    uksort($chosen, static fn ($a, $b) => ($order[$a] ?? 50) <=> ($order[$b] ?? 50));
    if (isset($chosen['page'], $view->facts['leaf'])) { $chosen = [$view->facts['leaf'] => $chosen['page']] + array_diff_key($chosen, ['page' => 0]); }
    return $view->path . ($chosen ? (str_contains($view->path, '?') ? '&' : '?') . http_build_query($chosen, '', '&') : '');
};
