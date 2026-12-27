<?php
namespace Collective;

/**
 * Says which question it is, or that there is a new one.
 *
 *     $says = static fn ($values) => Actions::get('shape_question')->says(null, $values);
 *     [$says(['kind' => 'photo', 'question' => 'image']), $says(['kind' => 'photo']), $says([])]  →  ['Which photo is it?', 'One more question', 'One more question']
 */
return function (?Idea $idea, array $values): string {
    [, , $row] = Actions::get('shape_question')->row($values);
    return $row ? (string) (($row['ask'] ?? '') ?: ($row['title'] ?? $row['name'])) : t('One more question');
};
