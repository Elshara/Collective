<?php
namespace Collective;

/**
 * Returns whether a display suits what is in a list: some are only for certain formats and for what is like them, others need a certain kind of answer.
 *
 *     [View::fits(Displays::get('index'), ['topic'], []), View::fits(Displays::get('index'), ['photo'], []), View::fits(Displays::get('list'), ['photo'], [])]  →  [true, false, true]
 *     [View::fits(Displays::get('calendar'), ['post'], ['line']), View::fits(Displays::get('calendar'), ['post'], ['line', 'span'])]  →  [false, true]
 *
 * What is talked about like a post is shown like a post, whatever people have called it:
 *
 *     Action::run('shape', null, ['title' => 'Rumour', 'like' => 'post', 'sees' => 'everyone'], olivia());
 *     View::fits(Displays::get('index'), ['rumour'], [])  →  true
 */
return function (Word $display, array $kinds, array $types): bool {
    if ($display->inner) { return false; }
    $names = $display->for ? [...$kinds, ...array_map(static fn ($kind) => (string) Kinds::find((string) $kind)?->like, $kinds)] : [];
    return (! $display->for || array_intersect((array) $display->for, $names)) && (! $display->needs || array_intersect((array) $display->needs, $types));
};
