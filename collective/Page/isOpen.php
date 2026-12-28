<?php
namespace Collective;

/**
 * Returns whether somebody without an account can open a page. Where the network is only for members, these are the pages that they
 * need to come in. Where each thing says for itself who can see it, there are also the pages about things that everyone can see; pages
 * that nobody has built for visitors, such as the search, stay closed. The fact "opens" of a page says how it is with this one: true if
 * it looks after that by itself, a function that knows it, or the name in its address under which stands what it is about.
 *
 *     $open = make('photo', ['title' => 'Open', 'audience' => 'everyone'], ada()); $inside = make('photo', ['audience' => 'members'], ada());
 *     ben()->audience = 'members'; ben()->save();
 *     $isOpen = fn (string $path, array $query = []) => Page::find($path, $query)->isOpen();
 *     [$isOpen($inside->url()), $isOpen('/search')]  →  [true, true]
 *     Setting::set('privacy', 'chosen');
 *     [$isOpen($open->url()), $isOpen($open->url() . '/embed'), $isOpen('/photos'), $isOpen('/share', ['about' => $open->id]), $isOpen('/@ada'), $isOpen('/')]  →  [true, true, true, true, true, true]
 *     [$isOpen($inside->url()), $isOpen('/@ben'), $isOpen('/articles'), $isOpen('/share', ['about' => $inside->id]), $isOpen('/search'), $isOpen('/discover')]  →  [false, false, false, false, false, false]
 *     Setting::set('privacy', 'members');
 *     [$isOpen($open->url()), $isOpen('/photos'), $isOpen('/sign-up')]  →  [false, false, true]
 */
return function (Page $page): bool {
    $word = $page->word;
    if ($word->open || Setting::get('privacy') === 'everyone') { return true; }
    if (Network::isClosed()) { return false; }
    if ($page->of) { return $page->of->isOpen(); }
    if ($page->idea) { return $page->idea->id && $page->idea->isOpen(); }
    if ($word->name === 'kind') { return Kind::isOpen(Kinds::get($page->rest[0])); }
    if ($word->opens instanceof \Closure) { return (bool) ($word->opens)(); }
    if (! is_string($word->opens)) { return (bool) $word->opens; }
    $about = $page->query[$word->opens] ?? null;
    return is_scalar($about) && Idea::get((int) $about)?->isOpen();
};
