<?php
namespace Collective;

/**
 * Shows the ideas of a list, in groups if somebody wants them, with ways to the next pages.
 *
 *     make('job', ['title' => 'Gardener', 'state' => 'public']); make('photo', ['title' => 'Roses']);
 *     $view = new View(['kinds' => ['photo', 'job'], 'group' => 'kind'], [], '/all');
 *     substr_count(View::contents($view), 'class="group-title"')  →  2
 */
return function (View $view): Html {
    $display = Displays::find((string) ($view->find->view['display'] ?? '')) ?? Displays::get('cards');
    if ($display->arranges) { return $display->show([], $view); } // makes its own selection: a calendar, a board
    $size = $view->size();
    $group = (string) ($view->find->view['group'] ?? '');
    if ($group === '') {
        $ideas = $view->find->ideas($size + 1, ($view->page - 1) * $size);
        $hasMore = count($ideas) > $size;
        if (! $ideas) { return Html::raw(''); }
        $shown = $display->show(array_slice($ideas, 0, $size, true), $view);
        return Html::join([$shown, $view->pages($hasMore)]);
    }
    $html = [];
    [$outside, Idea::$group] = [Idea::$group, $group];
    try { foreach (array_slice(View::inOrder($view, $group, $view->find->groups($group)), 0, 30, true) as $value => $count) {
        $part = new View(['where' => [...($view->find->view['where'] ?? []), [$group, 'is', (string) $value]], 'group' => '', 'size' => 6] + $view->find->view, [], $view->path, $view->person);
        $ideas = $part->find->ideas(6);
        if (! $ideas) { continue; }
        $title = View::nameOf($group, (string) $value);
        $html[] = [Html::h2(['class' => 'group-title'], $title, Html::small(Text::number($count), ['class' => 'muted']), $count > 6 ? Html::a(t('Show all'), ['href' => $view->address(['group' => null, 'where' => [...array_values((array) ($view->chosen['where'] ?? [])), [$group, 'is', (string) $value]]]), 'class' => 'small']) : null), $display->show($ideas, $part)];
    } } finally { Idea::$group = $outside; }
    return Html::join($html);
};
