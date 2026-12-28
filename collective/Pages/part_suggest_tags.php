<?php
namespace Collective;

/** Tags that begin like this, the most used ones first. */
return ['title' => 'Suggestions: tags', 'opens' => static fn (): bool => Kind::isWelcoming(), 'isData' => true, 'show' => static function (Page $page): array {
    $words = mb_strtolower(trim(ltrim((string) ($page->query['words'] ?? ''), '#')));
    if ($words === '') { return []; }
    $tags = Find::kind('tag', ['where' => [['name', 'starts', $words]], 'sort' => 'popular'])->ideas(8);
    return array_map(static fn ($tag) => ['id' => $tag->title, 'title' => $tag->title, 'about' => Text::count($tag->members, 'used once', 'used {n} times'), 'icon' => 'hash', 'address' => $tag->url()], array_values($tags));
}];
