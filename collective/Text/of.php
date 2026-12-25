<?php
namespace Collective;

/**
 * Returns a text in the language of the person who looks at it. Names in braces are replaced by values.
 *
 *     Text::of('Hello {name}!', ['name' => 'Ada'])  →  'Hello Ada!'
 *     Text::of('Nothing to {replace}')  →  'Nothing to {replace}'
 */
return function (string $text, array $values = []): string {
    $text = Text::translations()[$text] ?? $text;
    if (! $values) { return $text; }
    $replacements = [];
    foreach ($values as $name => $value) { $replacements['{' . $name . '}'] = is_int($value) ? Text::number($value) : (string) $value; }
    return strtr($text, $replacements);
};
