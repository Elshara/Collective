<?php
namespace Collective;
return ['title' => 'Formula', 'icon' => 'sigma', 'group' => 'insert', 'order' => 13, 'about' => 'Written as in TeX, shown as in a book, read aloud by screen readers', 'words' => 'math latex equation tex sum fraction', 'is' => 'math', 'takes' => ['formula'],
    'fields' => ['formula' => ['title' => 'Formula', 'type' => 'code', 'required' => true, 'most' => 5000, 'example' => '\frac{-b \pm \sqrt{b^2 - 4ac}}{2a}', 'help' => 'x^2, x_1, \frac{a}{b}, \sqrt{x}, \sum_{i=1}^n, \int, \alpha, \le, \begin{pmatrix} a & b \\\\ c & d \end{pmatrix}'], 'block' => ['title' => 'On a line of its own', 'type' => 'yes', 'default' => true]],
    'make' => static fn (array $values): Html => Html::raw(Markup::maths($values['formula'], (bool) $values['block'])),
    'read' => static fn (object $node): array => ['formula' => Markup::maths_of($node) ?? Markup::says($node), 'block' => ($node->has['display'] ?? '') === 'block']];
