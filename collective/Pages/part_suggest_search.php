<?php
namespace Collective;

/** Suggestions for the address field of browsers, in the form that they expect: [words, titles, descriptions, addresses]. */
return ['title' => 'Suggestions for browsers', 'isData' => true, 'keep' => 60, 'type' => 'application/x-suggestions+json; charset=utf-8', 'show' => static function (Page $page): array {
    $words = trim((string) (is_string($page->query['words'] ?? null) ? $page->query['words'] : ''));
    $ideas = mb_strlen($words) < 2 ? [] : [...Suggest::find($words, ['person', ...(Kind::isOn(Kinds::get('space')) ? ['space'] : [])], 3), ...Suggest::find($words, array_keys(array_diff_key(Kind::used(), ['person' => 0, 'space' => 0])), 6)];
    return [$words, array_map(static fn ($idea) => $idea->headline(), $ideas), array_map(static fn ($idea) => $idea->word()->called('One'), $ideas), array_map(static fn ($idea) => $idea->url(true), $ideas)];
}];
