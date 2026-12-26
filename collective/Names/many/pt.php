<?php
namespace Collective;

/**
 * Makes the plural of a Portuguese name.
 *
 *     array_map(static fn ($one) => (Names::get('many')->part('pt'))(['one' => $one]), ['foto', 'canção', 'lugar', 'mensagem', 'animal', 'lápis'])  →  ['fotos', 'canções', 'lugares', 'mensagens', 'animais', 'lápis']
 */
return function (array $names): string {
    [$head, $rest] = preg_split('/(?= (?:de|do|da|dos|das|para|em|com|por|que)\b)/u', (string) ($names['one'] ?? ''), 2) + ['', ''];
    $many = match (true) {
        (bool) preg_match('/ção$/u', $head) => mb_substr($head, 0, -2) . 'ões',
        (bool) preg_match('/m$/u', $head) => mb_substr($head, 0, -1) . 'ns',
        (bool) preg_match('/[aou]l$/u', $head) => mb_substr($head, 0, -1) . 'is',
        (bool) preg_match('/[rz]$/u', $head) => $head . 'es',
        (bool) preg_match('/s$/u', $head) => $head,
        default => $head . 's',
    };
    return $many . $rest;
};
