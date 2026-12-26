<?php
namespace Collective;

/**
 * Makes one form of a name from those that are given: by the rules of the language, or by putting them into a sentence.
 *
 *     Name::derive('new', ['one' => 'photo'])  →  'new photo'
 *     Name::derive('list', ['one' => 'recipe'])  →  'list of recipes'
 *     Name::derive('own_list', ['one' => 'recipe'])  →  'recipe list'
 *     Name::derive('doers', ['do' => 'share'])  →  'people who have shared it'
 *     Name::derive('doers', ['do' => 'add to a collection'])  →  'people who have used “Add to a collection”'
 *     Name::derive('many', ['one' => 'photo', 'many' => 'pictures'])  →  'pictures'
 */
return function (string $form, array $names): string {
    if (isset($names[$form]) && is_string($names[$form])) { return $names[$form]; }
    $name = Names::find($form);
    if (! $name) { return ''; }
    // One of them is needed to make all others
    if (! isset($names['one']) && isset($names['many'])) { $rule = $form === 'one' ? $name->part(strtok(Text::language(), '-')) : null; $names['one'] = $rule ? $rule($names) : $names['many']; if ($form === 'one') { return $names['one']; } }
    if (! isset($names['one']) && isset($names['do']) && $form !== 'doing') { $names['one'] = $names['many'] = Name::derive('doing', $names); }
    $rule = $name->part(strtok(Text::language(), '-'));
    if ($rule) { return $rule($names); }
    $text = (string) (str_contains((string) ($names['do'] ?? ''), ' ') && $name->long ? $name->long : $name->text);
    $text = Text::translations()[$text] ?? $text;
    if (is_array($text)) { $text = $text[$names['gender'] ?? ''] ?? reset($text); }
    return preg_replace_callback('/\{(\w+)\}/', static function ($match) use ($names, $form) {
        $other = lcfirst($match[1]);
        if ($other === $form || ! Names::exists($other)) { return $match[0]; }
        $text = Name::derive($other, $names);
        return $other === $match[1] ? $text : mb_strtoupper(mb_substr($text, 0, 1)) . mb_substr($text, 1);
    }, $text);
};
