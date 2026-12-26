<?php
namespace Collective;

/**
 * Says what a feed or a file is about: title, address, language, picture, and when something changed last.
 *
 *     $page = Page::find('/photos/feed'); $photo = make('photo', ['title' => 'Roses']);
 *     $about = Format::about($page, $page->of->view(), [$photo]);
 *     [$about['title'], $about['address'], $about['self'], $about['changed'] === $photo->changed]  →  ['Photos · ' . Setting::get('name'), 'https://network.example/photos', 'https://network.example/photos/feed', true]
 */
return function (Page $page, View $view, array $things = [], bool $hasMore = false): array {
    $origin = Request::origin();
    $network = (string) Setting::get('name');
    $full = static fn (string $url) => str_starts_with($url, '/') ? $origin . $url : $url;
    $thing = $page->of?->thing;
    $title = (string) ($view->facts['title'] ?? $thing?->headline() ?? '');
    $words = trim((string) ($view->chosen['words'] ?? ''));
    if ($words !== '') { $title = trim("$title: $words", ': '); }
    $picture = $thing?->picture ?: ((string) Setting::get('icon') ?: (string) Setting::get('picture'));
    return [
        'title' => $title === '' || $title === $network ? $network : "$title · $network", 'network' => $network,
        'about' => $thing ? ($thing->summary ?: Text::excerpt($thing->text, 400)) : (string) ($view->facts['about'] ?? Setting::get('description')),
        'address' => $full($view->path), 'self' => $origin . $page->address(['key' => $page->query['key'] ?? null]), 'next' => $hasMore ? $origin . $page->address(['page' => $view->page + 1]) : null,
        'picture' => $picture === '' ? $origin . '/icon?size=512' : $full($picture), 'icon' => $origin . '/icon?size=192', 'language' => $thing?->language ?: Text::language(),
        'changed' => max([0, ...array_map(static fn ($one) => max($one->changed, $one->published), $things)]), 'person' => $thing?->kind === 'person' ? $thing : null,
        'hub' => Pages::exists('hub') ? "$origin/hub" : null, 'thing' => $thing,
    ];
};
