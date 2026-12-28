<?php
namespace Collective;

/** After joining: what this network wants to know about somebody, if it wants to know anything. Then the first page. */
return ['title' => 'Welcome', 'frame' => 'alone', 'who' => ['member'], 'show' => static function (Page $page): ?Html {
    $page->isIndexed = false;
    if (! Actions::get('introduce')->fields([], [])) { return $page->go('/'); }
    $page->title = t('A little about you');
    $tags = is_string($page->query['tags'] ?? null) ? ['tags' => Text::tags($page->query['tags']) ?: [mb_substr($page->query['tags'], 0, 60)]] : [];
    return Html::join([Html::p(t('So that the others know who is there. You can change all of it at any time.')), Action::form(Actions::get('introduce'), [], $tags)]);
}];
