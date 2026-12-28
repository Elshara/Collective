<?php
namespace Collective;

return ['title' => 'Page', 'inner' => true, 'keep' => 60, 'show' => static function (Page $page): ?Html {
    $idea = $page->idea;
    if ($page->rest) { throw new Problem(t('This page does not exist.'), '', 404); }
    if ($page->word->name === 'page' && $page->path !== rawurldecode($idea->url())) { return $page->go($idea->url(), 301); }
    $page->title = $page->path === '/' ? (string) Setting::get('name') : $idea->title;
    $page->description = $idea->word()->says($idea);
    $page->picture = $idea->picture;
    $page->hasHeading = false;
    if ($page->path !== '/') { $page->isIndexed = Idea::isFindable($idea); $page->facts[] = Idea::described($idea); }
    return $idea->word()->shown($idea);
}];
