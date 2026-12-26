<?php
namespace Collective;

/**
 * Returns the numbers of the ideas that somebody has chosen for an action: "about" from the form, or "all" that a list has
 * found. The list itself is in there, sealed.
 *
 *     Action::ideas(['about' => '5, 7,7,x'])  →  [5, 7]
 *     Action::ideas(['about' => ['3', '4']])  →  [3, 4]
 *     $photo = make('photo', ['title' => 'Roses']); make('photo');
 *     Action::ideas(['about' => ['1'], 'all' => (new View(['kinds' => ['photo'], 'words' => 'roses']))->sealed()]) === [$photo->id]  →  true
 *     Action::ideas(['all' => 'something else'])  →  []
 */
return function (array $sent, int $most = 10000): array {
    if (is_string($sent['all'] ?? null) && $sent['all'] !== '' && ($facts = View::opened($sent['all'])) !== null) { return (new Find($facts))->ids($most); }
    $about = $sent['about'] ?? [];
    $ids = array_map('intval', is_array($about) ? array_filter($about, 'is_scalar') : explode(',', (string) $about));
    return array_slice(array_values(array_unique(array_filter($ids, static fn ($id) => $id > 0))), 0, $most);
};
