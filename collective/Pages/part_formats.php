<?php
namespace Collective;

/** Which formats fit to a text, the best first: for the button "Save as". */
return ['title' => 'Formats that fit', 'isData' => true, 'who' => ['member'], 'show' => static function (Page $page): array {
    $words = is_string($page->query['words'] ?? null) ? mb_substr($page->query['words'], 0, 2000) : '';
    return ['names' => array_values(array_unique(array_filter(array_map(static fn ($offer) => $offer['sends']['kind'] ?? '', $words === '' ? [] : Talk::offers($words)))))];
}];
