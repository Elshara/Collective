<?php
namespace Collective;

return ['title' => 'Idea', 'inner' => true, 'keep' => 60, 'view' => static function (Page $page): ?View {
    $idea = $page->idea;
    $kind = $idea->word();
    // What lies in an album or a collection, or else what others say about it
    if ($kind->holds) { return new View(['kinds' => (array) $kind->holds, 'place' => $idea->id, 'title' => $idea->headline(), 'sort' => 'newest', 'display' => array_intersect(['photo', 'video', '*'], (array) $kind->holds) ? 'gallery' : 'list'], $page->query, $idea->url()); }
    if ($kind->collects_links) { return new View(['ids' => Link::targets($idea->id, 'holds') ?: [0], 'title' => $idea->headline(), 'sort' => 'newest', 'display' => 'cards'], $page->query, $idea->url()); }
    return $kind->replies ? new View(['kinds' => ['comment'], 'answers' => true, 'root' => $idea->id, 'title' => t('Comments on {title}', ['title' => $idea->headline(60)]), 'sort' => 'newest', 'display' => 'list', 'bar' => false], $page->query, $idea->url()) : null;
}, 'show' => static function (Page $page): ?Html {
    $idea = $page->idea;
    $kind = $idea->word();
    if ($page->rest) { throw new Problem(t('This page does not exist.'), '', 404); }
    if ($idea->parent) { return $page->go($idea->url(), 301); }
    if ($page->path !== rawurldecode($idea->url()) && ! $page->wantsData()) { return $page->go($idea->url(), 301); }
    Page::about($page, $idea);
    $idea->seen();
    Notice::seen(Person::current(), $idea);
    return Html::join([Idea::card($idea, true), Sentence::answers($idea, $page), Sentence::company($idea), $idea->talk()]);
}];
