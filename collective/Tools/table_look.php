<?php
namespace Collective;
return ['title' => 'Look of the table', 'icon' => 'paintbrush', 'group' => 'table', 'order' => 14, 'words' => 'style border width striped', 'needs' => 'table', 'sets' => 'table', 'is' => 'table',
    'fields' => ['striped' => ['title' => 'Every other row is shaded', 'type' => 'yes'], 'sortable' => ['title' => 'Readers can sort it by a click on a heading', 'type' => 'yes'], 'narrow' => ['title' => 'Only as wide as necessary', 'type' => 'yes'], 'label' => ['title' => 'Name for screen readers', 'most' => 300]],
    'make' => static fn (array $values): array => ['class' => implode(' ', array_keys(array_filter(array_intersect_key($values, ['striped' => 1, 'sortable' => 1, 'narrow' => 1])))) ?: null, 'aria-label' => $values['label']],
    'read' => static fn (object $node): array => array_fill_keys(explode(' ', $node->has['class'] ?? ''), true) + ['label' => $node->has['aria-label'] ?? '']];
