<?php
namespace Collective;

/** Ideas with what is in them: spaces with albums, notes with notes below them. */
return ['title' => 'Tree', 'icon' => 'network', 'about' => 'With what is in them, branch by branch', 'order' => 16, 'for' => ['note', 'space', 'album', 'term'],
    'show' => static function (array $ideas, View $view): Html {
        $below = [];
        foreach ($ideas as $idea) { $above = $idea->place; $below[isset($ideas[$above]) ? $above : 0][] = $idea; }
        $branch = static function (int $id) use (&$branch, $below): ?Html { return empty($below[$id]) ? null : Html::ul(array_map(static fn ($idea) => Html::li(Html::a($idea->headline(100), ['href' => $idea->url()]), $branch($idea->id)), $below[$id])); };
        return Html::div(['class' => 'card tree', 'data-items' => true], $branch(0));
    }];
