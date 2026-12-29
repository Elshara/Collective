<?php
namespace Collective;

/** Functions with these words, and the way to them: for what stands in a toolbar. */
return ['title' => 'Suggestions: functions', 'isData' => true, 'who' => ['member'], 'show' => static function (Page $page): array {
    $words = is_string($page->query['words'] ?? null) ? mb_substr($page->query['words'], 0, 100) : '';
    return array_map(static fn ($one) => ['id' => $one['key'], 'title' => $one['title'], 'about' => implode(' › ', $one['way']) ?: ($one['says'] ?? ''), 'icon' => $one['icon'] ?? ''], Toolbar::offers(Menu::at(), $words));
}];
