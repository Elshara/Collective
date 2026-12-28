<?php
namespace Collective;

/** What the search field at the top offers while somebody types: people, spaces, tags, posts, and places in the program. */
return ['title' => 'Suggestions', 'isData' => true, 'show' => static function (Page $page): array {
    $words = trim((string) ($page->query['words'] ?? ''));
    if (mb_strlen($words) < 2) { return []; }
    $rows = [];
    foreach ([[['person'], 3], [array_filter(['space'], static fn ($name) => Kind::isOn(Kinds::get($name))), 3], [array_keys(array_diff_key(Kind::used(), ['person' => 0, 'space' => 0, 'comment' => 0, 'message' => 0, 'chat' => 0, 'tag' => 0])), 5]] as [$kinds, $most]) {
        foreach ($kinds ? Suggest::find($words, $kinds, $most) : [] as $idea) { $rows[] = Suggest::row($idea); }
    }
    // Whoever knows what a page is called gets there without looking for it in the menu
    $roles = ['visitor', ...Person::current()->rank()];
    foreach (Pages::all() as $name => $word) {
        if ($word->inner || $word->isData || ! array_intersect((array) $word->who, $roles) || ! $word->part && ! in_array($name, ['me', 'messages', 'notices', 'discover'], true)) { continue; }
        if (mb_stripos(t((string) $word->title), $words) !== false) { $rows[] = ['id' => $name, 'title' => t((string) $word->title), 'about' => $word->part ? t(ucfirst((string) $word->part)) : '', 'icon' => $word->icon, 'address' => '/' . strtr($name, '_', '/')]; }
        if (count($rows) > 12) { break; }
    }
    $rows[] = ['id' => 'search', 'title' => t('Search for “{words}”', ['words' => $words]), 'icon' => 'search', 'address' => '/search?words=' . rawurlencode($words)];
    return $rows;
}];
