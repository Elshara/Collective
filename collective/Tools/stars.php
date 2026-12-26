<?php
namespace Collective;
return ['title' => 'Stars', 'icon' => 'star', 'group' => 'insert', 'order' => 15, 'about' => 'What you think of something', 'words' => 'rating review meter score', 'is' => 'meter',
    'fields' => ['value' => ['title' => 'How many stars?', 'type' => 'choice', 'required' => true, 'default' => '4', 'options' => ['5' => '★★★★★', '4' => '★★★★☆', '3' => '★★★☆☆', '2' => '★★☆☆☆', '1' => '★☆☆☆☆', '0' => '☆☆☆☆☆']]],
    'make' => static fn (array $values): Html => Html::meter(['class' => 'stars', 'min' => 0, 'max' => 5, 'value' => $values['value'], 'aria-label' => t('{n} of {most} stars', ['n' => $values['value'], 'most' => 5])], str_repeat('★', (int) $values['value']) . str_repeat('☆', 5 - (int) $values['value'])),
    'read' => static fn (object $node): array => ['value' => (string) (int) ($node->has['value'] ?? 0)]];
