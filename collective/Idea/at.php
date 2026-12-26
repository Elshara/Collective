<?php
namespace Collective;

/**
 * Returns the idea whose page has the given address, or null.
 *
 *     $rose = make('photo', ['title' => 'Rose']);
 *     Idea::at("https://network.example/photos/$rose->id-rose")->id === $rose->id  →  true
 *     Idea::at('/@ada')->title  →  'Ada'
 *     Idea::at('/about/everything')  →  null
 */
return function (string $address): ?Idea {
    $origin = Request::origin();
    if (preg_match('@^https?://@i', $address)) {
        if (stripos($address, "$origin/") !== 0) { $row = Db::row('SELECT * FROM {idea} WHERE origin = ? LIMIT 1', [mb_substr($address, 0, 250)]); return $row ? Idea::from($row) : null; }
        $address = substr($address, strlen($origin));
    }
    [$path, $part] = explode('#', $address, 2) + ['', ''];
    if (preg_match('/^idea-(\d+)$/', $part, $match)) { return Idea::get((int) $match[1]); }
    $steps = explode('/', trim(rawurldecode(strtok($path, '?') ?: ''), '/'));
    if (count($steps) === 1) { return $steps[0] !== '' && $steps[0][0] === '@' ? Idea::called('person', substr($steps[0], 1)) : (Idea::called('space', $steps[0]) ?? Idea::called('page', $steps[0])); }
    foreach (Kinds::all() as $kind) {
        if ($steps[0] === $kind->address && preg_match('/^(\d+)(-|$)/', $steps[1], $match)) { $idea = Idea::get((int) $match[1]); return $idea?->kind === $kind->name ? $idea : null; }
        if ($kind->named && $kind->prefix !== '' && $steps[0] === $kind->prefix) { return Idea::called($kind->name, $steps[1]); }
    }
    return null;
};
