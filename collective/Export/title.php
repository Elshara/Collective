<?php
namespace Collective;

/**
 * Returns what a choice of things is called.
 *
 *     Export::title(ada(), ['what' => 'mine'])  →  'Everything by Ada'
 *     Export::title(ada(), ['ids' => [make('post', ['title' => 'Roses'], ada())->id]])  →  'Roses'
 *     Export::title(ada(), ['ids' => [1, 2, 3]])  →  '3 things'
 */
return static function (Person $person, array $choice): string {
    $what = (string) ($choice['what'] ?? 'mine');
    if (isset($choice['ids'])) { $ids = (array) $choice['ids']; return count($ids) === 1 ? (string) (Thing::get((int) reset($ids))?->headline(80) ?? '') : Text::count(count($ids), 'One thing', '{n} things'); }
    if (isset($choice['view'])) { return (string) ($choice['title'] ?? '') ?: implode(', ', array_map(static fn ($kind) => t((string) (Kinds::find($kind)?->plural ?? $kind)), array_slice((array) ($choice['view']['kinds'] ?? []), 0, 3))) ?: t('A list'); }
    return match (true) {
        $what === 'saved' => t('What {name} has saved', ['name' => $person->title]),
        $what === 'network' => (string) Setting::get('name'),
        str_starts_with($what, 'place:') => (string) Thing::get((int) substr($what, 6))?->headline(80),
        default => t('Everything by {name}', ['name' => $person->title]),
    };
};
