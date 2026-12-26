<?php
namespace Collective;
return ['title' => 'Begin at another number', 'icon' => 'list-ordered', 'group' => 'list', 'order' => 11, 'words' => 'start reversed count', 'needs' => 'ol', 'sets' => 'ol', 'is' => 'ol',
    'fields' => ['start' => ['title' => 'First number', 'type' => 'number', 'default' => 1], 'reversed' => ['title' => 'Count backwards', 'type' => 'yes'], 'type' => ['title' => 'Signs', 'type' => 'choice', 'options' => ['1' => '1, 2, 3', 'a' => 'a, b, c', 'A' => 'A, B, C', 'i' => 'i, ii, iii', 'I' => 'I, II, III']]],
    'make' => static fn (array $values): array => ['start' => (int) $values['start'] === 1 && ! $values['reversed'] ? null : (string) (int) $values['start'], 'reversed' => $values['reversed'] ? true : null, 'type' => $values['type']],
    'read' => static fn (object $node): array => ['start' => (int) ($node->has['start'] ?? 1), 'reversed' => isset($node->has['reversed']), 'type' => $node->has['type'] ?? null]];
