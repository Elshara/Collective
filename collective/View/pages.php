<?php
namespace Collective;

/**
 * Makes the ways to the other pages of a list. With JavaScript, more follows by itself.
 *
 *     $view = new View(['size' => 10], ['page' => 3], '/photos');
 *     str_contains(View::pages($view, true), 'href="/photos?page=4"')  →  true
 *     str_contains(View::pages($view, true), 'rel="prev"')  →  true
 *     (new View([], [], '/photos'))->pages(false)->isEmpty()  →  true
 */
return function (View $view, bool $hasMore): Html {
    if ($view->page === 1 && ! $hasMore) { return Html::raw(''); }
    $numbers = range(max(1, $view->page - 2), $view->page + ($hasMore ? 1 : 0));
    if ($numbers[0] > 1) { array_unshift($numbers, 1); }
    $link = static fn (int $n, mixed $text, array $more = []) => Html::li(Html::a($text, ['href' => $view->address(['page' => $n > 1 ? $n : null])] + $more));
    return Html::nav(['aria-label' => t('Pages'), 'data-does' => 'more'], Html::ul(['class' => 'pages'],
        $view->page > 1 ? $link($view->page - 1, t('Back'), ['rel' => 'prev']) : null,
        array_map(static fn ($n) => $n === $view->page ? Html::li(Html::span(Text::number($n), ['aria-current' => 'page'])) : $link($n, Text::number($n), ['aria-label' => t('Page {n}', ['n' => $n])]), $numbers),
        $hasMore ? $link($view->page + 1, t('Show more'), ['rel' => 'next']) : null));
};
