<?php
namespace Collective;

/** Comments, with the answers to them indented. */
return ['title' => 'Conversation', 'icon' => 'message-circle', 'order' => 17, 'for' => ['comment', 'message'],
    'show' => static function (array $things, View $view): Html {
        $below = [];
        foreach (Thing::warm($things) as $thing) { $below[isset($things[$thing->parent]) ? $thing->parent : 0][] = $thing; }
        $branch = static function (int $id, int $depth) use (&$branch, $below): ?Html { return empty($below[$id]) ? null : Html::ol(['class' => 'talk', 'data-items' => $depth === 0], array_map(static fn ($thing) => Html::li(Thing::comment($thing), $branch($thing->id, $depth + 1)), $below[$id])); };
        return $branch(0, 0) ?? Html::raw('');
    }];
