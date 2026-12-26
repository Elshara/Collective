<?php
namespace Collective;

/**
 * Shows a list, with everything around it.
 *
 *     make('photo', ['title' => 'Roses']); make('photo', ['title' => 'Tulips']);
 *     $html = (string) View::show(new View(['kinds' => ['photo']], ['words' => 'ros'], '/photos'));
 *     [str_contains($html, 'Roses'), str_contains($html, 'Tulips'), str_contains($html, 'role="search"')]  →  [true, false, true]
 *     str_contains(View::show(new View(['kinds' => ['photo'], 'empty' => 'No photos yet.'], ['words' => 'nothing'], '/photos')), 'Nothing fits')  →  true
 */
return function (View $view): Html {
    $contents = $view->contents();
    $isChosen = array_diff_key(array_filter($view->chosen), ['page' => 0, 'display' => 0, 'sort' => 0, 'size' => 0]);
    if ($contents->isEmpty()) {
        $contents = Html::div(['class' => 'card empty'], Icon::show($view->facts['icon'] ?? 'inbox'), Html::p($isChosen ? t('Nothing fits what you are looking for.') : t((string) ($view->facts['empty'] ?? 'There is nothing here yet.'))),
            $isChosen ? Html::p(Html::a(t('Show everything'), ['href' => $view->path])) : ($view->facts['start'] ?? null));
    }
    $id = 'list' . ($view->facts['id'] ?? '');
    return Html::section(['class' => 'view', 'id' => $id, 'data-list' => $id, 'aria-label' => $view->facts['title'] ?? t('Everything')], ($view->facts['bar'] ?? true) ? $view->bar() : null, $contents);
};
