<?php
namespace Collective;

/** Things with what is in them: spaces with albums, notes with notes below them. */
return ['title' => 'Tree', 'icon' => 'network', 'order' => 16, 'for' => ['note', 'space', 'album', 'term'],
    'show' => static function (array $things, View $view): Html {
        $below = [];
        foreach ($things as $thing) { $above = (int) ($thing->parent_note ?: $thing->place); $below[isset($things[$above]) ? $above : 0][] = $thing; }
        $branch = static function (int $id) use (&$branch, $below): ?Html { return empty($below[$id]) ? null : Html::ul(array_map(static fn ($thing) => Html::li(Html::a($thing->headline(100), ['href' => $thing->url()]), $branch($thing->id)), $below[$id])); };
        return Html::div(['class' => 'card tree', 'data-items' => true], $branch(0));
    }];
