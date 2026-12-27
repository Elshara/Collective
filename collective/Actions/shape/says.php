<?php
namespace Collective;

/**
 * Says what is being made, or changed.
 *
 *     $says = static fn ($values) => Actions::get('shape')->says(null, $values);
 *     [$says([]), $says(['kind' => 'photo']), $says(['kind' => 'person'])]  →  ['A new format', 'Photos', 'Profiles']
 */
return function (?Idea $idea, array $values): string {
    $kind = Kinds::find(is_string($values['kind'] ?? null) ? $values['kind'] : '');
    return ! $kind ? t('A new format') : ($kind->name === 'person' ? t('Profiles') : $kind->called('Section'));
};
