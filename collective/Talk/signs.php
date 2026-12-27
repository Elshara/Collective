<?php
namespace Collective;

/**
 * Returns what can be seen in a text without understanding it: is it a question, a name, a web address, a list, has it a time
 * or a blank? The fact "heard" of a kind says from these signs how likely it is meant.
 *
 *     $signs = Talk::signs("What do we sow?\n- Tomatoes\n- Peppers");
 *     [$signs['isQuestion'], $signs['first'], $signs['list'], $signs['isName']]  →  [true, 'What do we sow?', ['Tomatoes', 'Peppers'], false]
 *     [Talk::signs('Summer 2030')['isName'], Talk::signs('The roses are out!')['isName']]  →  [true, false]
 *     [Talk::signs('https://example.com/roses')['address'], Talk::signs('I grow ___ here')['hasBlank']]  →  ['https://example.com/roses', true]
 */
return function (string $words): array {
    $words = trim($words);
    $lines = array_values(array_filter(array_map('trim', preg_split('/\R/u', $words)), static fn ($line) => $line !== ''));
    $first = $lines[0] ?? '';
    $list = [];
    foreach ($lines as $line) { if (preg_match('/^(?:[-*•–]|\d{1,2}[.)])\s+(\S.*)$/u', $line, $match)) { $list[] = $match[1]; } }
    $address = preg_match('~^https?://\S+$~iD', $words) ? $words : '';
    return ['words' => $words, 'first' => $first, 'lines' => count($lines), 'length' => mb_strlen($words), 'list' => $list, 'address' => $address,
        'isVideo' => $address !== '' && Embed::fromUrl($address) !== null,
        'isQuestion' => preg_match('/[?？؟]["”’)]*$/u', $first) === 1,
        'hasBlank' => preg_match('/_{3,}|\{\{.+?\}\}/su', $words) === 1,
        'isName' => count($lines) === 1 && $address === '' && ! preg_match('/[.!?…:;]$/u', $first) && count(preg_split('/\s+/u', $first)) <= 6,
        'when' => Talk::when($words)];
};
