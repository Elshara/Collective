<?php
namespace Collective;

/**
 * Finds the function that somebody means who has written its short name or its title, and returns the short name. "Search (page:search)" is what a field shows, so
 * it is understood as well. If several could be meant, it says which ones there are.
 *
 *     Person::current(ada());
 *     $menu = Menu::at('/');
 *     [$menu->written('page:search'), $menu->written('Search (page:search)'), $menu->written('search'), $menu->written('Import'), $menu->written('-')]  →  ['page:search', 'page:search', 'page:search', 'page:import', '-']
 *     $menu->written('zzz')  →  throws
 *     $menu->written('page:nothing')  →  throws
 */
return function (Menu $menu, string $text): string {
    $text = trim($text);
    if (preg_match('/^(?:.*\()?([a-z]+:[^\s()]+)\)?$/uD', $text, $found) && Reader::find('Entry', (string) strtok($found[1], ':'))) { $text = $found[1]; }
    if ($text === '-' || str_contains($text, ':') && $menu->means($text) !== null) { return $text; }
    $hits = str_contains($text, ':') ? [] : Toolbar::offers($menu, $text, 8);
    foreach ($hits as $entry) { if (mb_strtolower($entry['title']) === mb_strtolower($text)) { return $entry['key']; } }
    if (count($hits) === 1) { return $hits[0]['key']; }
    throw new Problem($hits ? t('Several functions are found with “{words}”: {list}. Which one is meant?', ['words' => mb_strimwidth($text, 0, 60, '…'), 'list' => implode(', ', array_unique(array_column($hits, 'title')))]) : t('There is no function “{words}” here. Another word may find it.', ['words' => mb_strimwidth($text, 0, 60, '…')]));
};
