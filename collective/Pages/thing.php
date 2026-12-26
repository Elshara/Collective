<?php
namespace Collective;

return ['title' => 'Thing', 'inner' => true, 'keep' => 60, 'view' => static function (Page $page): ?View {
    $thing = $page->thing;
    $kind = $thing->word();
    // What lies in an album or a collection, or else what others say about it
    if ($kind->holds) { return new View(['kinds' => (array) $kind->holds, 'place' => $thing->id, 'title' => $thing->headline(), 'sort' => 'newest', 'display' => 'gallery'], $page->query, $thing->url()); }
    if ($kind->collects_links) { return new View(['ids' => Link::targets($thing->id, 'holds') ?: [0], 'title' => $thing->headline(), 'sort' => 'newest', 'display' => 'cards'], $page->query, $thing->url()); }
    return $kind->replies ? new View(['kinds' => ['comment'], 'answers' => true, 'root' => $thing->id, 'title' => t('Comments on {title}', ['title' => $thing->headline(60)]), 'sort' => 'newest', 'display' => 'list', 'bar' => false], $page->query, $thing->url()) : null;
}, 'show' => static function (Page $page): ?Html {
    $thing = $page->thing;
    $kind = $thing->word();
    if ($page->rest) { throw new Problem(t('This page does not exist.'), '', 404); }
    if ($thing->parent) { return $page->go($thing->url(), 301); }
    if ($page->path !== rawurldecode($thing->url()) && ! $page->wantsData()) { return $page->go($thing->url(), 301); }
    Page::about($page, $thing);
    $thing->seen();
    Notice::seen(Person::current(), $thing);
    return Html::join([Thing::card($thing, true), $thing->talk()]);
}];
