<?php
namespace Collective;

/**
 * Returns where it goes on after a step: with the next one that can be done, and after the last one with what has been built.
 *
 *     Person::current(olivia());
 *     Example::goes('about.page')  →  '/examples/about'
 *     $page = make('page', ['title' => 'About us', 'state' => 'draft'], olivia()); Example::note('about.page', $page->id);
 *     str_starts_with(Example::goes('about.page'), '/do/publish?kind=toolbar&')  →  true
 *     Example::note('about.link', true); $page->state = 'public'; $page->save();
 *     Example::goes('about.link')  →  $page->url()
 */
return function (string $code, ?Person $person = null): string {
    [$name, $step] = explode('.', $code, 2) + ['', ''];
    $example = Examples::get($name);
    $steps = Example::steps($example, $person);
    $after = array_slice($steps, (int) array_search($step, array_keys($steps), true) + 1);
    foreach ($after as $one) { if (in_array($one['state'], ['open', 'begun'], true)) { return $one['address']; } }
    $end = $steps[$example->ends ?? 'page'] ?? null;
    $idea = is_int($end['made'] ?? null) ? Idea::get($end['made']) : null;
    return $idea && $idea->state !== 'draft' ? $idea->landing() : "/examples/$name";
};
