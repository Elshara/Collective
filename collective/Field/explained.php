<?php
namespace Collective;

/**
 * Explains a question in one line, for help texts: what it asks, what can be answered, and what counts without an answer.
 *
 *     Field::explained(new Field('size', ['type' => 'choice', 'title' => 'Size', 'options' => ['s' => 'Small', 'l' => 'Large'], 'default' => 's']))  →  'Size. One of these: s, l. Usually s.'
 *     Field::explained(new Field('name', ['title' => 'What is your name?', 'required' => true]))  →  'What is your name? Needed.'
 *     Field::explained(new Field('open', ['type' => 'yes', 'title' => 'Open for all', 'help' => 'Everybody may add something']))  →  'Open for all. Everybody may add something. Yes or no. Usually no.'
 */
return function (Field $field): string {
    $isYes = $field->type()->is('yes');
    $options = ! $isYes && $field->type()->can('options') ? array_filter(array_map('strval', array_keys($field->options())), static fn ($one) => $one !== '') : [];
    $list = implode(', ', $options);
    if (mb_strlen($list) > 160) { $list = preg_replace('/,[^,]*$/', '', mb_substr($list, 0, 150)) . ' …'; } // languages, time zones, tools
    $default = $field->default;
    $parts = [t((string) $field->title), $field->help ? t((string) $field->help) : '',
        $isYes ? t('Yes or no') : ($options ? ($field->many ? t('Any of these: {list}', ['list' => $list]) : t('One of these: {list}', ['list' => $list])) : (mb_strlen((string) $field->example) > 8 ? t('For example {value}', ['value' => (string) $field->example]) : '')),
        $isYes ? t('Usually {value}', ['value' => $default ? t('yes') : t('no')]) : (is_scalar($default) && (string) $default !== '' && $default !== false ? t('Usually {value}', ['value' => (string) $default]) : ''),
        $field->required ? t('Needed') : ''];
    return implode(' ', array_map(static fn ($part) => preg_match('/[.?!:…]$/u', $part) ? $part : "$part.", array_filter($parts, static fn ($part) => $part !== '')));
};
