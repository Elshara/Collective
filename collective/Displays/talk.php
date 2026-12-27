<?php
namespace Collective;

/** Comments, with the answers to them indented. */
return ['title' => 'Conversation', 'icon' => 'message-circle', 'about' => 'Comments with the answers to them', 'order' => 17, 'for' => ['comment', 'message'],
    'show' => static function (array $ideas, View $view): Html {
        $below = [];
        foreach (Idea::warm($ideas) as $idea) { $below[isset($ideas[$idea->parent]) ? $idea->parent : 0][] = $idea; }
        $branch = static function (int $id, int $depth) use (&$branch, $below): ?Html { return empty($below[$id]) ? null : Html::ol(['class' => 'talk', 'data-items' => $depth === 0], array_map(static fn ($idea) => Html::li(Idea::comment($idea), $branch($idea->id, $depth + 1)), $below[$id])); };
        return $branch(0, 0) ?? Html::raw('');
    }];
