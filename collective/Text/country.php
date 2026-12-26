<?php
namespace Collective;

/**
 * Returns the code of a country, given its name in English or in the language of the page, or its code.
 *
 *     [Text::country('Germany'), Text::country('gb'), Text::country('united states'), Text::country('Nowhere')]  →  ['DE', 'GB', 'US', '']
 */
return function (string $name): string {
    static $known = [];
    $name = mb_strtolower(trim($name));
    $language = Text::language();
    if (! isset($known[$language])) {
        $known[$language] = ['usa' => 'US', 'uk' => 'GB', 'great britain' => 'GB', 'england' => 'GB', 'scotland' => 'GB', 'wales' => 'GB', 'holland' => 'NL', 'the netherlands' => 'NL', 'czech republic' => 'CZ'];
        $field = new Field('country', ['type' => 'country']);
        foreach (['en', $language] as $in) { Text::language($in); foreach ($field->options() as $code => $title) { $known[$language][mb_strtolower((string) $title)] = (string) $code; $known[$language][strtolower((string) $code)] = (string) $code; } }
        Text::language($language);
    }
    return $known[$language][$name] ?? '';
};
