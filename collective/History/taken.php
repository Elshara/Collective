<?php
namespace Collective;

/**
 * Returns the name of the action that has been taken back with an entry of the history, or '' if it says something else.
 * What was new has been deleted then, and what was deleted is there again: those entries say "undo:" and the name as "via".
 *
 *     $post = make('post', ['title' => 'A'], ada()); Action::run('edit', $post, ['title' => 'B'], ada()); $last = static fn () => History::of(['idea' => $post->id])[0];
 *     History::taken($last())  →  ''
 *     Action::run('undo', null, ['step' => 'last'], ada());
 *     [History::taken($last()), $last()['action']]  →  ['edit', 'undo']
 *     Action::run('delete', $post, [], ada()); Action::run('undo', null, ['step' => 'last'], ada());
 *     [History::taken($last()), $last()['action']]  →  ['delete', 'restore']
 */
return fn (array $row): string => $row['action'] === 'undo' ? (string) $row['via'] : (str_starts_with((string) $row['via'], 'undo:') ? substr($row['via'], 5) : '');
