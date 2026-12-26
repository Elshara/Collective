<?php
namespace Collective;

/**
 * Makes the bar above a list: search, filter, sort, and how the list looks. It is a form, so it works without JavaScript.
 *
 *     $bar = (string) View::bar(new View(['kinds' => ['photo', 'video']], ['where' => [['tags', 'is', 'roses']]], '/photos'));
 *     [str_contains($bar, 'name="words"'), str_contains($bar, 'name="sort"'), str_contains($bar, 'name="display"'), str_contains($bar, 'class="chips"')]  →  [true, true, true, true]
 *     str_contains(View::bar(new View(['words' => false, 'sorts' => [], 'displays' => [], 'filters' => []], [], '/')), '<form')  →  false
 */
return function (View $view): Html {
    $chosen = $view->find->view;
    $choose = static fn (string $name, array $options, string $title, ?string $current) => count($options) < 2 ? null : Html::label(Html::span($title, ['class' => 'only-heard']),
        Html::select(['name' => $name], array_map(static fn ($id, $text) => Html::option($text, ['value' => $id, 'selected' => (string) $id === $current]), array_keys($options), $options)));
    $words = ($view->facts['words'] ?? '') === false ? null : Html::label(['class' => 'view-words'], Html::span(t('Search in this list'), ['class' => 'only-heard']), Icon::show('search'), Html::input(['type' => 'search', 'name' => 'words', 'value' => $view->chosen['words'] ?? '', 'placeholder' => t('Search in this list')]));
    $sorts = View::sorts($view);
    $displays = array_map(static fn ($word) => t((string) $word->title), $view->displays());
    $filter = $view->filter();
    if (! $words && count($sorts) < 2 && count($displays) < 2 && $filter->isEmpty()) { return Html::raw(''); }
    $kept = array_diff_key(array_filter($view->chosen, 'is_string'), ['words' => 0, 'sort' => 0, 'display' => 0, 'page' => 0, 'group' => 0, 'turn' => 0]);
    parse_str((string) parse_url($view->path, PHP_URL_QUERY), $more);
    return Html::join([
        Html::form(['class' => 'view-bar', 'action' => strtok($view->path, '?'), 'role' => 'search', 'aria-label' => isset($view->facts['title']) ? t('Search and sort: {title}', ['title' => (string) $view->facts['title']]) : t('Search and sort'), 'data-does' => 'sift'], array_map(static fn ($name, $value) => is_string($value) ? Html::input(['type' => 'hidden', 'name' => $name, 'value' => $value]) : null, array_keys($more + $kept), $more + $kept),
            $words, $filter, $choose('sort', $sorts, t('Order'), (string) ($chosen['sort'] ?? 'newest')), $choose('display', $displays, t('How it looks'), (string) ($chosen['display'] ?? 'cards')),
            Html::button(t('Show this'), ['class' => 'small-button', 'data-only' => 'without-script'])),
        $view->chips(),
    ]);
};
