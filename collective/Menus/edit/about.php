<?php
namespace Collective;

return ['title' => 'Edit', 'about' => 'Change what is open, value by value, and take back what has been done', 'icon' => 'pencil', 'order' => 20, 'doors' => [
    'parts' => ['What stands on it', 'layers'],
    'values' => ['Change', 'pencil', 'value by value, with how each is now'],
    'part' => static fn (string $id, Menu $menu): ?array => ($part = Idea::get((int) $id)) && $menu->person->sees($part) ? [$part->headline(50), (string) $part->word()->icon] : null,
]];
