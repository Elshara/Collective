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
 *     Page::find($photo->url())->idea->id === $photo->id  →  true
 *     Page::find('/@ada')->idea->id === ada()->id  →  true
 *     $space = make('space', ['title' => 'Gardeners', 'name' => 'gardeners']);
 *     [Page::find('/gardeners/members')->word->name, Page::find('/gardeners/members')->rest]  →  ['space', ['members']]
 *     $chat = Chat::between([ada(), ben()]);
 *     [Page::find('/messages')->word->name, Page::find($chat->url())->word->name]  →  ['messages', 'chat']
 *     Page::find('/nothing/like/this')  →  null
 *
 * After a move, the number in an old address may belong to another idea. Then its words say which one was meant:
 *
 *     $import = make('import', ['format' => 'json', 'site' => 'old.example', 'options' => ['kinds' => ['article' => 'article']]], cora());
 *     $roses = make('article', ['title' => 'Roses']);
 *     $import->take(['id' => '9', 'kind' => 'article', 'title' => 'Tulips', 'text' => 'Red', 'url' => "https://old.example/articles/$roses->id-tulips"]);
 *     [Page::find("/articles/$roses->id-tulips")->idea->title, Page::find("/articles/$roses->id-an-older-name")->idea->title, Page::find("/articles/$roses->id")->idea->title]  →  ['Tulips', 'Roses', 'Roses']
 *
 *     $feed = Page::find('/photos/feed.rss');
 *     [$feed->word->name, $feed->rest, $feed->of->word->name]  →  ['feed', ['rss'], 'kind']
 *     $copy = Page::find($photo->url() . '.md');
 *     [$copy->word->name, $copy->rest, $copy->idea->id === $photo->id]  →  ['written', ['md'], true]
 *     [Page::find('/photos.md'), Page::find($photo->url() . '.exe')->word->name]  →  [null, 'idea']
 */
return function (string $path, array $query = []): ?Page {
    $parts = array_values(array_filter(explode('/', $path), static fn ($part) => $part !== ''));
    $path = '/' . implode('/', $parts);
    if (count($parts) > 8) { return null; }
    if (! $parts) { return new Page(Pages::get('home'), '/', [], $query); }
    $last = end($parts);
    $before = '/' . implode('/', array_slice($parts, 0, -1));
    // Every list and every idea can be had in other forms: /photos/feed.json, /photos/25-roses/embed, /events/34-picnic.ics
    if (preg_match('/^(feed|embed)(?:\.([a-z_]+))?$/D', $last, $match)) {
        if (! $of = Page::find($before, $query)) { return null; }
        $page = new Page(Pages::get($match[1]), $path, array_slice($match, 2), $query);
        $page->of = $of;
        $page->idea = $of->idea;
        return $page;
    }
    if (str_contains($path, '.')) {
        // Files that programs look for at fixed places: robots.txt, .well-known/webfinger
        $word = preg_match('@^/[a-z0-9./_-]+$@D', $path) ? Pages::find(trim(strtr($path, './-', '___'), '_')) : null;
        if ($word && $word->at === substr($path, 1)) { return new Page($word, $path, [], $query); }
        if (preg_match('/^(.+)\.([a-z0-9]{2,8})$/D', $last, $match) && Format::of($match[2], 'idea') && ! ($last[0] === '@' && Idea::called('person', substr($last, 1)))) {
            $of = Page::find(rtrim($before, '/') . "/$match[1]", $query);
            if ($of?->idea?->id && ! $of->rest) {
                $page = new Page(Pages::get('written'), $path, [$match[2]], $query);
                $page->of = $of;
                $page->idea = $of->idea;
                return $page;
            }
        }
    }
    // The longest name wins: /manage/people is a page of its own, /manage/anything belongs to /manage. But /messages is a page,
    // and /messages/47 is a conversation
    $isNumbered = ctype_digit($parts[1][0] ?? '') && array_filter(Kinds::all(), static fn ($kind) => $kind->address === $parts[0]);
    for ($n = min(4, count($parts)); $n > ($isNumbered ? 1 : 0); $n--) {
        $name = strtr(implode('/', array_slice($parts, 0, $n)), ['-' => '_', '/' => '_', '_' => '?']);
        if (preg_match('/^[a-z][a-z0-9_]*$/D', $name) && ($word = Pages::find($name)) && ! $word->inner && ! $word->at) { return new Page($word, $path, array_slice($parts, $n), $query); }
    }
    $idea = null;
    $rest = array_slice($parts, 1);
    if ($parts[0][0] === '@') { $idea = Idea::called('person', substr($parts[0], 1)); }
    else {
        foreach (Kinds::all() as $kind) {
            if ($parts[0] === $kind->address && ! ctype_digit($parts[1][0] ?? '')) {
                if (! isset($parts[1]) || $kind->prefix !== $kind->address) { return isset($parts[2]) ? null : new Page(Pages::get('kind'), $path, [$kind->name, ...$rest], $query); }
            }
            if (! isset($parts[1])) { continue; }
            if ($parts[0] === $kind->address) {
                $idea = Idea::get((int) $parts[1]);
                $idea = $idea?->kind === $kind->name ? $idea : null;
                // The words behind the number belong to something else: after a move, ideas have other numbers, and this may be an address from before
                if ($idea && ! str_starts_with("$parts[1]-", "$idea->id-" . Text::slug($idea->title) . '-')) { $idea = Idea::formerly("/$parts[0]/$parts[1]") ?? $idea; }
            }
            if (! $idea && $kind->named && $kind->prefix !== '' && $parts[0] === $kind->prefix) { $idea = Idea::called($kind->name, $parts[1]) ?? ($kind->name === 'tag' ? Idea::make('tag', ['name' => mb_strtolower($parts[1]), 'title' => $parts[1]], Person::guest()) : null); }
            if ($idea) { $rest = array_slice($parts, 2); break; }
        }
        $idea ??= Idea::called('space', $parts[0]) ?? Idea::called('page', $parts[0]);
    }
    if (! $idea) { return null; }
    $page = new Page(Pages::get($idea->word()->page ?? (Pages::find($idea->kind)?->inner ? $idea->kind : 'idea')), $path, $rest, $query);
    $page->idea = $idea;
    return $page;
};
