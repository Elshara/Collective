<?php
namespace Collective;
return ['title' => 'Button', 'icon' => 'mouse-pointer', 'group' => 'insert', 'order' => 2, 'about' => 'A link that catches the eye', 'words' => 'call to action cta', 'is' => 'a.button', 'takes' => ['text'],
    'fields' => ['text' => ['title' => 'Text', 'required' => true, 'most' => 100], 'address' => ['title' => 'Address', 'required' => true, 'most' => 2000, 'control' => 'page', 'example' => 'https://'],
        'colour' => ['title' => 'Colour', 'type' => 'colour'], 'round' => ['title' => 'Round', 'type' => 'yes'], 'place' => ['title' => 'Place', 'type' => 'choice', 'options' => ['center' => 'In the middle', 'right' => 'On the right']], 'window' => ['title' => 'Open it in a new window', 'type' => 'yes']],
    'make' => static fn (array $values): Html => Html::p(['style' => $values['place'] ? 'text-align:' . $values['place'] : null], Html::a(['class' => ['button', 'round' => $values['round']], 'href' => Tool::address($values['address']), 'target' => $values['window'] ? '_blank' : null,
        'style' => $values['colour'] ? 'background-color:' . $values['colour'] . ';color:' . (Look::contrast($values['colour'], '#ffffff') >= 4.5 ? '#ffffff' : '#000000') : null], $values['text'])),
    'read' => static function (object $node): array {
        $link = Markup::find([$node], 'a');
        preg_match('/background-color:\s*([^;]+)/', $link->has['style'] ?? '', $colour);
        return ['text' => Markup::says($link), 'address' => $link->has['href'] ?? '', 'colour' => $colour[1] ?? null, 'round' => str_contains($link->has['class'] ?? '', 'round'), 'window' => ($link->has['target'] ?? '') === '_blank', 'place' => preg_match('/text-align:\s*(center|right)/', $node->has['style'] ?? '', $match) ? $match[1] : null];
    }];
