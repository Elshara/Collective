<?php
namespace Collective;

/** Ideas with these words in the title: for fields for ideas, for links in the editor. */
return ['title' => 'Suggestions: ideas', 'isData' => true, 'who' => ['member'], 'show' => static function (Page $page): array {
    $kinds = array_values(array_intersect(explode(',', (string) ($page->query['kinds'] ?? '')), array_keys(Kinds::all()))) ?: array_keys(Kind::used());
    return array_map(static fn ($one) => Suggest::row($one), array_values(Suggest::find((string) ($page->query['words'] ?? ''), $kinds, 8)));
}];
