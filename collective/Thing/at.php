<?php
namespace Collective;

/**
 * Returns the thing whose page has the given address, or null.
 *
 *     $rose = make('photo', ['title' => 'Rose']);
 *     Thing::at("https://network.example/photos/$rose->id-rose")->id === $rose->id  →  true
 *     Thing::at('/@ada')->title  →  'Ada'
 *     Thing::at('/about/everything')  →  null
 */
return function (string $address): ?Thing {
    $origin = Request::origin();
    if (preg_match('@^https?://@i', $address)) {
        if (stripos($address, "$origin/") !== 0) { $row = Db::row('SELECT * FROM {thing} WHERE origin = ? LIMIT 1', [mb_substr($address, 0, 250)]); return $row ? Thing::from($row) : null; }
        $address = substr($address, strlen($origin));
    }
    [$path, $part] = explode('#', $address, 2) + ['', ''];
    if (preg_match('/^thing-(\d+)$/', $part, $match)) { return Thing::get((int) $match[1]); }
    $steps = explode('/', trim(rawurldecode(strtok($path, '?') ?: ''), '/'));
    if (count($steps) === 1) { return $steps[0] !== '' && $steps[0][0] === '@' ? Thing::called('person', substr($steps[0], 1)) : (Thing::called('space', $steps[0]) ?? Thing::called('page', $steps[0])); }
    foreach (Kinds::all() as $kind) {
        if ($steps[0] === $kind->address && preg_match('/^(\d+)(-|$)/', $steps[1], $match)) { $thing = Thing::get((int) $match[1]); return $thing?->kind === $kind->name ? $thing : null; }
        if ($kind->named && $kind->prefix !== '' && $steps[0] === $kind->prefix) { return Thing::called($kind->name, $steps[1]); }
    }
    return null;
};
