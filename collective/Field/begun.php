<?php
namespace Collective;

/**
 * Begins a question that asks for a kind of answer, with the words that come ready with it or with one's own. What means the same everywhere,
 * such as a price or a place, has the same name in the program everywhere; the names that are there already are given.
 *
 *     Field::begun('span')  →  ['name' => 'time', 'type' => 'span', 'title' => 'When?', 'ask' => 'When is it?', 'isAsked' => true]
 *     Field::begun('span', '', ['time'])  →  ['type' => 'span', 'title' => 'When?', 'ask' => 'When is it?', 'isAsked' => true]
 *     Field::begun('number', 'How many minutes does it take?')  →  ['type' => 'number', 'title' => 'How many minutes does it take?', 'ask' => 'How many minutes does it take?', 'isAsked' => true]
 *     [Field::begun('money', 'What do you want for it?')['name'], isset(Field::begun('lines', 'What do you need?')['name'])]  →  ['price', false]
 *     array_column(Field::begun('rows', 'What goes into it?')['fields'], 'ask')  →  ['What is it?']
 */
return function (string $type, string $ask = '', array $names = []): array {
    $facts = Fields::get($type)->facts;
    $ready = t((string) ($facts['asks'] ?? ''));
    $isReady = $ask === '' || $ask === $ready;
    $usual = (string) ($facts['usual'] ?? '');
    // Only what the program itself calls like this means the same everywhere
    $isNamed = $usual !== '' && ! in_array($usual, $names, true) && ($isReady || Field::taken($usual, '?'));
    return ($isNamed ? ['name' => $usual] : []) + ['type' => $type, 'title' => $isReady ? t((string) ($facts['short'] ?? $facts['title'] ?? $type)) : mb_substr($ask, 0, 100), 'ask' => $isReady ? $ready : $ask, 'isAsked' => true]
        + (in_array($type, ['rows', 'group'], true) ? ['fields' => [['name' => 'what', 'type' => 'line', 'title' => t('What?'), 'ask' => t('What is it?'), 'required' => true]]] : []);
};
