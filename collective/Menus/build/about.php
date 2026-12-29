<?php
namespace Collective;

return ['title' => 'Build', 'about' => 'What this network is made of: formats and their questions, pages, lists, buttons, toolbars', 'icon' => 'blocks', 'order' => 40, 'doors' => [
    'formats' => ['Formats', 'shapes', 'What people can add here, such as recipes or events: what each of them asks, and how it looks'],
    'examples' => ['Examples', 'lightbulb', 'A forum, a blog, events, photos: step by step, with a reason for every answer'],
    'format' => static fn (string $name): ?array => $name === 'person' ? [t('Profiles'), (string) Kinds::get('person')->icon, t('What people say about themselves')] : (($kind = Kinds::find($name)) ? [$kind->called('Section'), (string) $kind->icon, Kind::about($kind)] : null),
    'questions' => static fn (): array => [t('What is asked'), 'text-cursor-input', t('The questions that somebody answers who makes one')],
    // Each kind of building block says itself, with its fact "menu", that it stands here
    'things' => static fn (string $name): ?array => ($kind = Kinds::find($name)) && $kind->group === 'building' ? [$kind->called('Many'), (string) $kind->icon, t((string) $kind->about)] : null,
    'example' => static fn (string $name): ?array => ($one = Examples::find($name)) ? [t((string) $one->title), (string) $one->icon, t((string) $one->about)] : null,
]];
