<?php
namespace Collective;

/**
 * Finds functions by their words: each word has to occur in the title, in what it says, or in the way that leads to it. What begins with the words comes first, and
 * what belongs to the page that is open before the same for something else.
 *
 *     Person::current(olivia());
 *     $menu = Menu::at('/');
 *     [$menu->find('event')[0]['title'], $menu->find('new event')[0]['way'], $menu->find('no such thing')]  →  ['Event', ['File', 'New'], []]
 *     array_column($menu->find('currency'), 'way')[0]  →  ['Settings', 'All values', 'Money']
 */
return function (Menu $menu, string $words, int $most = 40, ?array $all = null): array {
    $words = array_filter(explode(' ', Text::plain(mb_strtolower($words))), static fn ($word) => $word !== '');
    if (! $words) { return []; }
    $hits = $seen = [];
    foreach ($all ?? $menu->flat() as $n => $entry) {
        $title = mb_strtolower($entry['title']);
        $text = mb_strtolower(implode(' ', [$entry['title'], ...$entry['way'], $entry['is'] ?? '', $entry['says'] ?? '', $entry['also'] ?? '']));
        $rank = $title === implode(' ', $words) ? -1 : 0; // exactly what somebody has written comes first
        foreach ($words as $word) {
            if (! str_contains($text, $word)) { continue 2; }
            $rank += str_starts_with($title, $word) ? 0 : (preg_match('/(?<!\pL)' . preg_quote($word, '/') . '/u', $title) ? 1 : (str_contains($title, $word) ? 2 : 4));
        }
        // The same thing can stand in two menus: it is found once
        $does = json_encode([$entry['address'] ?? $entry['runs'] ?? $entry['branch'] ?? $entry['key'] ?? '', $entry['sends'] ?? null]);
        if (isset($seen[$does])) { continue; }
        $seen[$does] = true;
        $hits[] = [$rank * 10000 + count($entry['way']) * 1000 + $n, $entry];
    }
    usort($hits, static fn ($a, $b) => $a[0] <=> $b[0]);
    return array_column(array_slice($hits, 0, $most), 1);
};
