<?php
namespace Collective;

/**
 * Returns the question in which menu at the top something stands that somebody has built: a page, a list, a button, a menu of one's own. There, it has a group with the name of the network. Without an
 * answer, it is where it belongs by what it does (see Menu/built.php).
 *
 *     $field = new Field('menu', Field::inMenu());
 *     [array_slice(array_keys($field->options()), 0, 3), $field->options()['none'], $field->text('view')]  →  [['file', 'view', 'build'], 'In none of them', 'View']
 */
return static fn (): array => ['type' => 'choice', 'icon' => 'menu', 'title' => 'In the menu', 'ask' => 'In which menu does it stand?', 'help' => 'The menu at the top is on every page. Whoever cannot see it does not find it there either.', 'without' => 'Where it belongs by what it does',
    'options' => static fn (): array => array_map(static fn ($menu) => t((string) $menu->title), Menu::standard()) + ['none' => t('In none of them')], 'literal' => true, 'show' => 'none', 'order' => 44, 'group' => 'More', 'question' => 'where'];
