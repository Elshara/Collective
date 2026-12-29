<?php
namespace Collective;

/**
 * Shows a list, and what somebody has chosen to see of it. How it is shown is decided in the menu “View”; see Menus/view/holds.php.
 *
 *     make('photo', ['title' => 'Roses']); make('photo', ['title' => 'Tulips']);
 *     $html = (string) View::show(new View(['kinds' => ['photo']], ['words' => 'ros'], '/photos'));
 *     [str_contains($html, 'Roses'), str_contains($html, 'Tulips'), str_contains($html, 'Remove the filter: ros'), str_contains($html, '/do/only?of=')]  →  [true, false, true, false]
 *     str_contains(View::show(new View(['kinds' => ['photo'], 'empty' => 'No photos yet.'], ['words' => 'nothing'], '/photos')), 'Nothing fits')  →  true
 *     str_contains(View::show(new View(['kinds' => ['photo'], 'title' => '2 photos', 'heading' => true], [], '/photos')), 'aria-labelledby="list-title"><h2 id="list-title"')  →  true
 *     substr_count(View::show(new View(['kinds' => ['photo'], 'adds' => Html::a('New photo')], [], '/photos')), 'New photo')  →  1
 *     substr_count(View::show(new View(['kinds' => ['video'], 'adds' => Html::a('New video')], [], '/videos')), 'New video')  →  1
 *     str_contains(View::show(new View(['kinds' => ['video'], 'empty' => '', 'bar' => false], [], '/videos')), 'class="card empty"')  →  false
 *     str_contains(View::show(new View(['kinds' => ['photo'], 'moves' => 25], [], '/photos')), 'data-does="arrange" data-in="25"')  →  true
 */
return function (View $view): Html {
    $contents = $view->contents();
    $isChosen = array_diff_key(array_filter($view->chosen), ['page' => 0, 'display' => 0, 'sort' => 0, 'size' => 0]);
    $adds = isset($view->facts['adds']) && ! $view->facts['adds']->isEmpty() ? Html::p($view->facts['adds']) : null;
    if ($contents->isEmpty() && ($view->facts['empty'] ?? null) !== '') {
        $contents = Html::div(['class' => 'card empty'], Icon::show($view->facts['icon'] ?? 'inbox'), Html::p($isChosen ? t('Nothing fits what you are looking for.') : t((string) ($view->facts['empty'] ?? 'There is nothing here yet.'))),
            $isChosen ? Html::p(Html::a(t('Show everything'), ['href' => $view->path])) : ($view->facts['start'] ?? $adds));
        if (! $isChosen) { $adds = null; }
    }
    if (! empty($view->facts['moves'])) { $contents = Html::div(['data-does' => 'arrange', 'data-in' => $view->facts['moves']], $contents); }
    $id = 'list' . ($view->facts['id'] ?? '');
    $title = $view->facts['title'] ?? t('Everything');
    $hasHeading = ! empty($view->facts['heading']);
    if ($hasHeading) { $contents = View::deeper($contents); }
    // A table that can be scrolled is a region of its own, with the same name
    $isRegion = (bool) Displays::find((string) ($view->find->view['display'] ?? ''))?->isRegion;
    return Html::section(['class' => 'view', 'id' => $id, 'data-list' => $id, 'aria-label' => $hasHeading || $isRegion ? null : $title, 'aria-labelledby' => $hasHeading && ! $isRegion ? "$id-title" : null], $hasHeading ? Html::h2(['id' => "$id-title", 'class' => 'view-title'], $title) : null, $adds, ($view->facts['bar'] ?? true) ? $view->chips() : null, $contents);
};
