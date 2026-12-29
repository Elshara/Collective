<?php
namespace Collective;

return ['title' => 'Format', 'about' => 'What people can add here: what each of them asks, how it looks, and what can be done with it', 'icon' => 'shapes', 'order' => 50, 'may' => 'shape', 'doors' => [
    'others' => ['Formats', 'shapes', 'all that there are'],
    'one' => static fn (string $name): ?array => $name === 'person' ? [t('Profiles'), (string) Kinds::get('person')->icon, t('what people say about themselves')] : (($kind = Kinds::find($name)) ? [$kind->called('Section'), (string) $kind->icon, Kind::about($kind)] : null),
    'questions' => static fn (string $name): ?array => [$name === 'person' ? t('What is asked about people') : t('What is asked'), 'text-cursor-input'],
    'buttons' => static fn (string $name): ?array => [$name === 'person' ? t('Buttons on every profile') : t('Buttons on each of them'), 'mouse-pointer-click'],
]];
