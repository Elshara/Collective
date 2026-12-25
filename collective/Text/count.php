<?php
namespace Collective;

/**
 * Returns a text for a number of something, with the plural forms of the language.
 *
 *     Text::count(1, 'One reply', '{n} replies')  →  'One reply'
 *     Text::count(1200, 'One reply', '{n} replies')  →  '1,200 replies'
 *     Text::count(0, 'One reply', '{n} replies')  →  '0 replies'
 */
return function (int $n, string $one, string $many, array $values = []): string {
    $forms = Text::translations()["$one|$many"] ?? [$one, $many];
    $text = $forms[Text::form($n)] ?? end($forms);
    return strtr($text, ['{n}' => Text::number($n)] + array_combine(array_map(static fn ($name) => '{' . $name . '}', array_keys($values)), array_map('strval', $values)));
};
