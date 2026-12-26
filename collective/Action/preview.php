<?php
namespace Collective;

/**
 * Shows what somebody is about to post. An action can say itself how that looks ("shows").
 *
 *     (string) Action::preview(Actions::get('reply'), [make('post')], ['text' => '<p>Yes!</p>'])  →  '<p>Yes!</p>'
 *     (string) Action::preview(Actions::get('fill_in'), [make('post', ['text' => '<p>I like {{flower}}</p>'])], ['said' => ['flower' => 'roses']])  →  '<p>I like <span class="filled">roses</span></p>'
 *     (string) Action::preview(Actions::get('like'), [make('post')], [])  →  ''
 */
return function (Word $action, array $ideas, array $values): Html {
    if ($action->can('shows')) { return $action->shows($ideas, $values); }
    $text = is_array($values['text'] ?? null) ? (string) ($values['text']['html'] ?? '') : (string) ($values['text'] ?? '');
    return Html::join([empty($values['title']) ? null : Html::h2((string) $values['title']), Html::raw($text === '' ? '' : Markup::shown($text))]);
};
