<?php
namespace Collective;

return ['title' => 'Thing', 'inner' => true, 'keep' => 60, 'show' => static function (Page $page): ?Html {
    $thing = $page->thing;
    $kind = $thing->word();
    if ($page->rest) { throw new Problem(t('This page does not exist.'), '', 404); }
    if ($thing->parent) { return $page->go($thing->url(), 301); }
    if ($page->path !== rawurldecode($thing->url()) && ! $page->wantsData()) { return $page->go($thing->url(), 301); }
    Page::about($page, $thing);
    $thing->seen();
    return Html::join([Thing::card($thing, true), $thing->talk()]);
}];
