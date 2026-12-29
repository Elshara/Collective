<?php
namespace Collective;

/**
 * Shows how much is new behind an entry of a menu, or behind all that it holds: a number, and nothing if there is none. A page that stays open keeps it up to date (see
 * Scripts/pulse.js).
 *
 *     (string) Menu::waits(['title' => 'Messages', 'counts' => ['messages', 2]])  →  '<span class="badge" data-counts="messages">2</span>'
 *     (string) Menu::waits(['title' => 'Talk', 'holds' => ['-', ['title' => 'Notices', 'counts' => ['notices', 1]], ['title' => 'Messages', 'counts' => ['messages', 2]]]])  →  '<span class="badge" data-counts="notices messages">3</span>'
 *     (string) Menu::waits(['title' => 'Notices', 'counts' => ['notices', 0]])  →  '<span class="badge" data-counts="notices" hidden></span>'
 *     Menu::waits(['title' => 'Search'])  →  null
 */
return function (array $entry): ?Html {
    $waits = [];
    $look = static function (array $one) use (&$look, &$waits): void {
        if (isset($one['counts'])) { $waits[$one['counts'][0]] = (int) $one['counts'][1]; }
        foreach ($one['holds'] ?? [] as $part) { if (is_array($part)) { $look($part); } }
    };
    $look($entry);
    $n = array_sum($waits);
    return $waits ? Html::span($n ?: '', ['class' => 'badge', 'data-counts' => implode(' ', array_keys($waits)), 'hidden' => ! $n]) : null;
};
