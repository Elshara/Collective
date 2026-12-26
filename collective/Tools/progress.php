<?php
namespace Collective;
return ['title' => 'Progress', 'icon' => 'loader', 'group' => 'insert', 'order' => 14, 'about' => 'A bar that shows how much is done', 'words' => 'bar percent goal', 'is' => 'progress',
    'fields' => ['label' => ['title' => 'What is it about?', 'required' => true, 'most' => 100], 'value' => ['title' => 'How much?', 'type' => 'number', 'required' => true, 'least' => 0, 'default' => 50], 'most' => ['title' => 'Of how many?', 'type' => 'number', 'required' => true, 'least' => 1, 'default' => 100]],
    'make' => static fn (array $values): Html => Html::p($values['label'], ' ', Html::progress(['value' => $values['value'], 'max' => $values['most'], 'aria-label' => $values['label']], Text::number(100 * $values['value'] / $values['most']) . ' %'), ' ', Text::number($values['value']) . ' / ' . Text::number($values['most'])),
    'read' => static fn (object $node): array => ['label' => $node->has['aria-label'] ?? '', 'value' => (float) ($node->has['value'] ?? 0), 'most' => (float) ($node->has['max'] ?? 1)]];
