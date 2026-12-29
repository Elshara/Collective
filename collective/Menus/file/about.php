<?php
namespace Collective;

return ['title' => 'File', 'about' => 'Make something new, open, copy, keep, take in and take along', 'icon' => 'file', 'order' => 10, 'doors' => [
    'new' => ['New', 'plus', 'a post, a page, a format: whatever can be made here'],
    'open' => ['Open', 'folder-open', 'what you have begun, made or saved, and everything that a search finds'],
    'example' => static fn (string $name, Menu $menu): ?array => $name === '' ? [t('By example'), 'lightbulb', t('a forum, a blog, events, photos: step by step, with a reason for every answer')]
        : (($one = Examples::find($name)) ? [t((string) $one->title), (string) $one->icon, t((string) $one->about)] : null),
    'question' => ['Question', 'text-cursor-input', 'one more thing that a format asks for'],
]];
