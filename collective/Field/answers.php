<?php
namespace Collective;

/**
 * Returns what the question about the kind of answer offers, for the facts of a field: every kind of answer in a few words, its icon, what
 * it is good for, and which of them are rare. In a question that holds others, nothing can hold others again.
 *
 *     $facts = Field::answers();
 *     [$facts['options']['number'], $facts['icons']['number'], $facts['explains']['lines'], in_array('emoji', $facts['rare'], true)]  →  ['a number', 'hash', 'Ingredients, steps, features: one in each line', true]
 *     [isset($facts['options']['rows']), isset(Field::answers('', true)['options']['rows']), isset($facts['options']['audience']), isset(Field::answers('audience')['options']['audience'])]  →  [true, false, false, true]
 */
return function (string $current = '', bool $isInside = false): array {
    $types = array_filter(Fields::all(), static fn ($type) => $type->name === $current || ! $type->inner && ! ($isInside && in_array($type->name, ['rows', 'group', 'formula'], true)));
    uasort($types, static fn ($a, $b) => $a->order <=> $b->order);
    $noun = static fn (Word $type): string => t((string) ($type->facts['noun'] ?? mb_strtolower((string) $type->title)));
    $about = static fn (Word $type): string => (string) ($type->facts['about'] ?? '');
    return ['type' => 'choice', 'literal' => true, 'options' => array_map($noun, $types), 'icons' => array_map(static fn ($type) => (string) $type->icon, $types),
        'explains' => array_map(static fn ($type) => mb_strtolower($about($type)) === mb_strtolower((string) ($type->facts['noun'] ?? '')) ? '' : $about($type), $types),
        'rare' => array_keys(array_filter($types, static fn ($type) => (bool) ($type->facts['isRare'] ?? false)))];
};
