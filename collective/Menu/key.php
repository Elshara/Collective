<?php
namespace Collective;

/**
 * Returns the short name of an entry, by which it can be asked for again, and put into a toolbar: "page:search", "deed:pin", "menu:file/new" (see Entry). What it
 * does with the idea that is open, it does later with the one that is open then. Without a name, it cannot stand anywhere else.
 *
 *     Person::current(ada());
 *     $post = make('post', ['title' => 'Tea'], ada());
 *     $menu = Menu::at($post->url());
 *     $key = static fn (array $entry) => $menu->key($entry);
 *     [$key(['branch' => 'file/new']), $key(['runs' => 'print']), $key(['address' => '/photos']), $key(['address' => '/me?tab=saved']), $key(['address' => $post->url()]) === "idea:$post->id"]  →  ['menu:file/new', 'run:print', 'kind:photo', 'page:me?tab=saved', true]
 *     [$key(['address' => '/do/pin', 'sends' => ['about' => $post->id]]), $key(['address' => '/do/edit?about=7']), $key(['address' => '/do/invite_friends']), $key(['address' => '/do/publish?kind=photo']), $key(['address' => 'https://example.org'])]  →  ['deed:pin', 'deed:edit?about=7', 'do:invite_friends', 'add:photo', '']
 *     $key($menu->entry('page:search', ['title' => 'Find it']))  →  'page:search'
 */
return function (Menu $menu, array $entry): string {
    if (isset($entry['key'])) { return (string) $entry['key']; }
    if (isset($entry['branch'])) { return "menu:$entry[branch]"; }
    if (isset($entry['runs'])) { return $entry['runs'] === 'copy' ? '' : "run:$entry[runs]"; }
    $address = (string) ($entry['address'] ?? '');
    if (! str_starts_with($address, '/') || str_starts_with($address, '//')) { return ''; }
    $path = rawurldecode((string) parse_url($address, PHP_URL_PATH));
    parse_str((string) parse_url($address, PHP_URL_QUERY), $query);
    $query = array_diff_key(($entry['sends'] ?? []) + $query, ['_alone' => 0]);
    $with = static fn (array $query): string => $query ? '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '';
    if (preg_match('~^/do/([a-z][\w-]*)$~D', $path, $found)) {
        $action = Action::known($found[1], $menu->person);
        if (! $action) { return ''; }
        if (isset($query['of']) && $menu->list && $query['of'] === $menu->list->address(['page' => null])) { unset($query['of']); }
        if ($action->on === 'nothing') { return "do:$action->name" . $with($query); }
        if ($action->on === 'kind') { return isset($query['kind']) ? 'add:' . $query['kind'] . $with(array_diff_key($query, ['kind' => 0])) : ''; }
        if ((int) ($query['about'] ?? 0) === ($menu->part ?? $menu->idea)?->id) { unset($query['about'], $query['in']); }
        return "deed:$action->name" . $with($query);
    }
    $page = Page::find($path, $query);
    if (! $page) { return ''; }
    if ($page->idea?->id && ! $query && $page->idea->url() === $address) { return "idea:{$page->idea->id}"; }
    if ($page->word->name === 'kind' && ! $query && count($page->rest) === 1) { return "kind:{$page->rest[0]}"; }
    return ! $page->rest && ! $page->idea && Page::at($page->word->name) === $path ? "page:{$page->word->name}" . $with($query) : "at:$address";
};
