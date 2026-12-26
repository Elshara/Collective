<?php
namespace Collective;

/** Begins the page. With "style", the looks are in a file of their own, for packages with many pages. */
return function (array $about): string {
    $safe = static fn (?string $text) => htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE);
    return '<!DOCTYPE html>' . "\n" . '<html lang="' . $safe($about['language'] ?? 'en') . '" dir="auto"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . $safe($about['title'] ?? '') . '</title>'
        . (isset($about['style']) ? '<link rel="stylesheet" href="' . $safe($about['style']) . '">' : '<style>' . Formats::get('html')->style() . '</style>') . '</head><body>' . (isset($about['back']) ? '<nav><a href="index.html">' . $safe($about['back']) . '</a></nav>' : '')
        . '<header><h1>' . $safe($about['title'] ?? '') . '</h1>' . (empty($about['about']) ? '' : '<p>' . $safe($about['about']) . '</p>') . "</header>\n";
};
