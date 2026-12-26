<?php
namespace Collective;

/**
 * A list that programs subscribe to: /feed, /photos/feed, /gardeners/feed.rss, /tag/roses/feed.json, /events/feed.ics. What
 * can be chosen on the page of the list can be chosen here as well: /photos/feed?words=roses&sort=best.
 */
return ['title' => 'Feed', 'inner' => true, 'isData' => true, 'open' => true, 'keep' => 300, 'show' => static function (Page $page): string {
    $page->isIndexed = false;
    $format = Format::of((string) ($page->rest[0] ?? 'atom'), 'feed') ?? throw new Problem(t('This page does not exist.'), '', 404);
    // Feed readers cannot sign in. Members have addresses with a key of their own
    $key = $page->query['key'] ?? '';
    if (is_string($key) && $key !== '') { Person::current(Person::passed($key, 'feed') ?? throw new Problem(t('This address does not work any more.'), '', 403)); }
    $page->of->allow();
    $changes = (array) $format->view;
    $view = $page->of->view(['size' => min(200, max(1, (int) ($page->query['size'] ?? $changes['size'] ?? 30))), 'group' => '', 'sort' => 'newest']) ?? throw new Problem(t('This page does not exist.'), '', 404);
    if (isset($changes['where'])) { $view = new View(['where' => [...(array) ($view->facts['where'] ?? []), ...$changes['where']]] + $view->facts, $view->chosen, $view->path, $view->person); }
    $size = $view->size();
    $ideas = $view->find->ideas($size + 1, ($view->page - 1) * $size);
    $hasMore = count($ideas) > $size;
    $ideas = Idea::warm(array_slice($ideas, 0, $size, true));
    $page->type = (string) $format->type;
    if ($format->isFile) { $page->headers['Content-Disposition'] = 'inline; filename="' . (Text::slug((string) ($view->facts['title'] ?? '')) ?: 'network') . ".$format->ending\""; }
    return Format::write($format, $ideas, Format::about($page, $view, $ideas, $hasMore));
}];
