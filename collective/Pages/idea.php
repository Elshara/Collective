<?php
namespace Collective;

return ['title' => 'Idea', 'inner' => true, 'keep' => 60, 'view' => static function (Page $page): ?View {
    $idea = $page->idea;
    $kind = $idea->word();
    if ($kind->is('view')) { return View::built($idea, $page->query); }
    // What is in an album or a course, or else what others say about it
    if ($kind->holds) { return new View($idea->within(['title' => $idea->headline(), 'sort' => 'newest', 'display' => $kind->shows['*']['display'] ?? 'list']), $page->query, $idea->url()); }
    return $kind->talk ? new View(['kinds' => ['comment'], 'answers' => true, 'root' => $idea->id, 'title' => t('Comments on {title}', ['title' => $idea->headline(60)]), 'sort' => 'newest', 'display' => 'list', 'bar' => false], $page->query, $idea->url()) : null;
}, 'show' => static function (Page $page): ?Html {
    $idea = $page->idea;
    $kind = $idea->word();
    if ($page->rest) { throw new Problem(t('This page does not exist.'), '', 404); }
    if ($idea->parent) { return $page->go($idea->url(), 301); }
    if ($page->path !== rawurldecode($idea->url()) && ! $page->wantsData()) { return $page->go($idea->url(), 301); }
    Page::about($page, $idea);
    $idea->seen();
    // A list that somebody has built is the page
    if ($kind->is('view')) { $page->hasHeading = true; return Html::join([$idea->contents('body'), $page->view()->show()]); }
    Notice::seen(Person::current(), $idea);
    return Html::join([Idea::card($idea, true), $idea->neighbours(), $idea->shelf(), Sentence::answers($idea, $page), Sentence::company($idea), $idea->talk()]);
}];
