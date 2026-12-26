<?php
namespace Collective;

/**
 * Returns what the form for something new shows before anybody has entered something.
 *
 *     $before = Actions::get('publish')->part('before');
 *     [$before([], ['kind' => 'post']), array_column($before([], ['kind' => 'kind'])['fields'], 'name')[0]]  →  [[], 'title']
 */
return function (array $ideas, array $values = []): array {
    $kind = Kinds::find(is_string($values['kind'] ?? null) ? $values['kind'] : 'post');
    return $kind?->can('values') ? array_filter(Idea::make($kind->name)->values(), static fn ($value) => ! in_array($value, [null, '', 0, false, []], true)) : [];
};
