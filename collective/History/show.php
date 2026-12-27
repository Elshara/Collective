<?php
namespace Collective;

/**
 * Shows what has happened, with the changes and a button for taking each of them back.
 *
 *     $post = make('post', ['title' => 'Old'], ada()); Action::run('edit', $post, ['title' => 'New'], ada()); Person::current(ada());
 *     $html = (string) History::show(History::of(['idea' => $post->id]), true);
 *     [str_contains($html, '<del>Old</del>'), str_contains($html, '<ins>New</ins>'), str_contains($html, 'action="/do/undo"')]  →  [true, true, true]
 *
 * What has been done with many ideas at once stands together where the ideas are named.
 *
 *     $other = make('post', [], ada()); Action::run('pin', [$post, $other], [], ada());
 *     $html = (string) History::show(History::of(['person' => ada()->id]), true, true);
 *     [substr_count($html, 'Pinned'), str_contains($html, '2 ideas'), str_contains($html, 'Take all back')]  →  [1, true, true]
 *     Action::run('undo', null, ['step' => 'last'], ada());
 *     substr_count(History::show(History::of(['person' => ada()->id]), true, true), 'Taken back')  →  1
 */
return function (array $rows, bool $mayUndo = false, bool $showsIdea = false): Html {
    // The sign that something is being taken back in the background says nothing to people, see undoAll.php
    $rows = array_filter($rows, static fn ($row) => $row['idea'] || $row['action'] !== 'undo' || ! str_contains($row['via'], ' '));
    $rows = array_values(array_filter(array_map(static fn ($row) => History::seen($row), $rows)));
    if (! $rows) { return Html::p(t('Nothing has happened yet.'), ['class' => 'muted']); }
    Idea::many(array_merge(array_column($rows, 'person'), array_column($rows, 'idea'))); // all at once
    $entries = [];
    $last = '';
    foreach ($rows as $row) {
        $sign = ! $showsIdea || ! $row['idea'] ? '' : (string) ($row['was']['_of'] ?? (str_contains($row['via'], ' ') ? $row['via'] : ''));
        if ($sign !== '') { $sign = "$row[person] $row[action] $sign"; }
        if ($sign !== '' && $sign === $last) { $entries[array_key_last($entries)][] = $row; } else { $entries[] = [$row]; }
        $last = $sign;
    }
    return Html::ol(['class' => 'lines history'], array_map(static fn ($entry) => History::entry($entry, $mayUndo, $showsIdea), $entries));
};
