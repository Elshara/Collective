<?php
namespace Collective;

/**
 * Finds the page that belongs to an address, or returns null.
 *
 *     Page::find('/')->word->name  →  'home'
 *     [Page::find('/do/like')->word->name, Page::find('/do/like')->rest]  →  ['do', ['like']]
 *     Page::find('/photos')->word->name  →  'kind'
 *     Page::find('/sign-in')->word->name  →  'sign_in'
 *     Page::find('/sign_in')  →  null
 *     $photo = make('photo', ['title' => 'Our garden']);
 *     Page::find($photo->url())->thing->id === $photo->id  →  true
 *     Page::find('/@ada')->thing->id === ada()->id  →  true
 *     $space = make('space', ['title' => 'Gardeners', 'name' => 'gardeners']);
 *     [Page::find('/gardeners/members')->word->name, Page::find('/gardeners/members')->rest]  →  ['space', ['members']]
 *     $chat = Chat::between([ada(), ben()]);
 *     [Page::find('/messages')->word->name, Page::find($chat->url())->word->name]  →  ['messages', 'chat']
 *     Page::find('/nothing/like/this')  →  null
 */
return function (string $path, array $query = []): ?Page {
    $parts = array_values(array_filter(explode('/', $path), static fn ($part) => $part !== ''));
    $path = '/' . implode('/', $parts);
    if (count($parts) > 8) { return null; }
    if (! $parts) { return new Page(Pages::get('home'), '/', [], $query); }
    // The longest name wins: /manage/people is a page of its own, /manage/anything belongs to /manage. But /messages is a page,
    // and /messages/47 is a conversation
    $isNumbered = ctype_digit($parts[1][0] ?? '') && array_filter(Kinds::all(), static fn ($kind) => $kind->address === $parts[0]);
    for ($n = min(4, count($parts)); $n > ($isNumbered ? 1 : 0); $n--) {
        $name = strtr(implode('/', array_slice($parts, 0, $n)), ['-' => '_', '/' => '_', '_' => '?']);
        if (preg_match('/^[a-z][a-z0-9_]*$/D', $name) && ($word = Pages::find($name)) && ! $word->inner) { return new Page($word, $path, array_slice($parts, $n), $query); }
    }
    $thing = null;
    $rest = array_slice($parts, 1);
    if ($parts[0][0] === '@') { $thing = Thing::called('person', substr($parts[0], 1)); }
    else {
        foreach (Kinds::all() as $kind) {
            if ($parts[0] === $kind->address && ! ctype_digit($parts[1][0] ?? '')) {
                if (! isset($parts[1]) || $kind->prefix !== $kind->address) { return isset($parts[2]) ? null : new Page(Pages::get('kind'), $path, [$kind->name, ...$rest], $query); }
            }
            if (! isset($parts[1])) { continue; }
            if ($parts[0] === $kind->address) { $thing = Thing::get((int) $parts[1]); $thing = $thing?->kind === $kind->name ? $thing : null; }
            if (! $thing && $kind->named && $kind->prefix !== '' && $parts[0] === $kind->prefix) { $thing = Thing::called($kind->name, $parts[1]) ?? ($kind->name === 'tag' ? Thing::make('tag', ['name' => mb_strtolower($parts[1]), 'title' => $parts[1]], Person::guest()) : null); }
            if ($thing) { $rest = array_slice($parts, 2); break; }
        }
        $thing ??= Thing::called('space', $parts[0]) ?? Thing::called('page', $parts[0]);
    }
    if (! $thing) { return null; }
    $page = new Page(Pages::get(Pages::find($thing->kind)?->inner ? $thing->kind : 'thing'), $path, $rest, $query);
    $page->thing = $thing;
    return $page;
};
