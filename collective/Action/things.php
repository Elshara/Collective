<?php
namespace Collective;

/**
 * Returns the numbers of the things that somebody has chosen for an action: "about" from the form, or everything that a
 * list has found.
 *
 *     Action::things(['about' => '5, 7,7,x'])  →  [5, 7]
 *     Action::things(['about' => ['3', '4']])  →  [3, 4]
 *     $photo = make('photo', ['title' => 'Roses']); make('photo');
 *     Action::things(['all' => '1', 'about' => ['1'], 'view' => (new View(['kinds' => ['photo'], 'words' => 'roses']))->sealed()]) === [$photo->id]  →  true
 */
return function (array $sent, int $most = 10000): array {
    if (! empty($sent['all']) && is_string($sent['view'] ?? null) && ($facts = View::opened($sent['view'])) !== null) { return (new Find($facts))->ids($most); }
    $about = $sent['about'] ?? [];
    $ids = array_map('intval', is_array($about) ? array_filter($about, 'is_scalar') : explode(',', (string) $about));
    return array_slice(array_values(array_unique(array_filter($ids, static fn ($id) => $id > 0))), 0, $most);
};
