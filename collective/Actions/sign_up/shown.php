<?php
namespace Collective;

/**
 * Shows what a visitor has begun, while they say who they are: it appears as soon as they have joined.
 *
 *     $post = make('post'); $wizard = Wizard::of(Actions::get('reply'), [$post]);
 *     $wizard->sent = ['text' => 'I like roses'];
 *     str_contains(Reader::find('Actions/sign_up', 'shown')([], ['begun' => $wizard->keep()->code]), 'I like roses')  →  true
 *     Reader::find('Actions/sign_up', 'shown')([], [])  →  null
 */
return function (array $ideas, array $given): ?Html {
    $begun = Action::begun($given['begun'] ?? null);
    if (! $begun) { return null; }
    $shown = Action::preview(Actions::get($begun['action']), Idea::many($begun['ideas']), $begun['values']);
    return Html::div(['class' => 'begun'], Html::p(t('It is kept. As soon as you have joined, it appears here with your name.')), $shown->isEmpty() ? null : Html::blockquote(['class' => 'prose'], $shown));
};
