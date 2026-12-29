<?php
namespace Collective;

/** What is known about a thing, or about the list that is open: /details?about=17 for an idea, /details?of=/photos for a page. */
return ['title' => 'Details', 'about' => 'What it is, where it comes from, and how many have seen it', 'menu' => 'local/known', 'icon' => 'info', 'frame' => 'full', 'pops' => true, 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $menu = Menu::here($page);
    if (! empty($page->query['about'])) {
        $idea = Idea::get((int) $page->query['about']);
        if (! $idea || ! $menu->person->sees($idea)) { throw new Problem(t('It does not exist any more.'), '', 404); }
        [$page->title, $page->about, $rows] = [$idea->headline(100), '', $idea->knowledge()];
    } else {
        if (! $menu->list) { throw new Problem(t('This page does not exist.'), '', 404); }
        [$page->title, $page->about, $rows] = [t((string) ($menu->list->facts['title'] ?? '')) ?: $menu->page->title, '', $menu->list->knowledge()];
    }
    $page->way = $menu->path(['at:/details' . ($menu->part ?? $menu->idea ? '?about={idea}' : '?of=' . rawurlencode($menu->of))]);
    $link = static fn (string $title, array $one) => isset($one['address']) ? Html::a($title, ['href' => $one['address'], 'data-does' => empty($one['asks']) ? null : 'ask']) : Html::span($title);
    $value = static fn (array $row) => match (true) {
        isset($row['with']) => Api::copied($row['with'], $row['title'], t('Copy the address')),
        isset($row['holds']) => Html::join(array_map(static fn ($one) => $link($one['title'], $one), $row['holds']), ', '),
        default => $link($row['is'], $row),
    };
    return Html::join([Page::top($page), Html::dl(['class' => 'facts'], array_map(static fn ($row) => Html::div(['class' => isset($row['with']) ? 'broad' : null], Html::dt($row['title']), Html::dd($value($row))), $rows))]);
}];
