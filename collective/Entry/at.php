<?php
namespace Collective;

/**
 * Leads to an address: "at:/events?sort=soon". What it is called has to be said besides.
 *
 *     Person::current(ada());
 *     Menu::at('/')->entry('at:/events?sort=soon', ['title' => 'What is coming up'])['address']  →  '/events?sort=soon'
 *     Menu::at('/')->entry('at:/manage/roles', ['title' => 'Roles'])  →  null
 *
 * Where it says {idea}, it leads to something about the idea that is open:
 *
 *     $post = make('post', [], ada());
 *     [Menu::at($post->url())->entry('at:/same?about={idea}')['address'] === "/same?about=$post->id", Menu::at('/photos')->entry('at:/same?about={idea}')]  →  [true, null]
 *     Menu::at($post->url())->entry('at:/details?about={idea}')['asks']  →  true
 *
 * And where it says {list}, to something about the list that is open:
 *
 *     [Menu::at('/photos?sort=best')->entry('at:/export?of={list}')['address'], Menu::at('/settings')->entry('at:/export?of={list}')]  →  ['/export?of=%2Fphotos%3Fsort%3Dbest', null]
 */
return function (Menu $menu, string $path, array $given = []): ?array {
    $idea = $menu->part ?? $menu->idea;
    if (in_array('{idea}', $given, true) && ! $idea || in_array('{list}', $given, true) && ! $menu->list) { return null; }
    $given = array_map(static fn ($value) => match ($value) { '{idea}' => $idea->id, '{list}' => $menu->list->address(['page' => null]), default => $value }, $given);
    $page = Page::find($path, $given);
    $kind = $page?->word->name === 'kind' ? Kinds::find((string) $page->rest[0]) : null;
    $address = $path . ($given ? '?' . http_build_query($given, '', '&') : '');
    return str_starts_with($address, '/') && Page::opens($address) ? ['title' => $kind?->called('Section') ?? ($page?->idea?->id && ! str_contains($path, '/history') ? $page->idea->headline(60) : t((string) ($page?->word->title ?: $address))), 'icon' => (string) ($kind?->icon ?: $page?->word->icon ?: 'arrow-right'), 'address' => $address] + ($page?->word->pops ? ['asks' => true] : ['isHere' => $menu->of === $address]) : null;
};
