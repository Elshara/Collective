<?php
namespace Collective;

/**
 * Says a condition in words: with the titles of the fields, and of their answers. The function says what a value is called where that needs
 * more than the field, such as a person behind a number.
 *
 *     $fields = Field::list(['deal' => ['type' => 'choice', 'title' => 'Offer', 'options' => ['sell' => 'For sale', 'give' => 'To give away']], 'price' => ['title' => 'Price'], 'sold' => ['type' => 'yes', 'title' => 'Sold'], 'seen' => ['type' => 'done', 'title' => 'Seen']]);
 *     Condition::says(['deal', 'is', 'sell'], $fields)  →  'Offer is “For sale”'
 *     Condition::says(['deal', 'in', ['sell', 'give']], $fields)  →  'Offer is one of “For sale, To give away”'
 *     [Condition::says(['price', 'filled'], $fields), Condition::says(['sold', 'no'], $fields), Condition::says(['seen', 'filled'], $fields)]  →  ['Price is filled in', 'Sold is “No”', 'Seen is “Yes”']
 *     Condition::says(['any', [['deal', 'is', 'sell'], ['price', 'more', 5]]], $fields)  →  'Offer is “For sale” or Price is more than “5”'
 *     Condition::says(['person', 'is', ada()->id], [], static fn ($name, $value) => Idea::get($value)->title)  →  'person is “Ada”'
 */
return function (array $condition, array $fields = [], ?callable $called = null): string {
    [$name, $how, $wants] = array_values($condition) + ['', '', ''];
    if (in_array($name, ['any', 'all', 'not'], true) && is_array($how)) {
        $all = implode(' ' . ($name === 'any' ? t('or') : t('and')) . ' ', array_map(static fn ($one) => Condition::says((array) $one, $fields, $called), $how));
        return $name === 'not' ? t('not: {what}', ['what' => $all]) : $all;
    }
    $word = is_string($how) ? Conditions::find($how) : null;
    $field = $fields[$name] ?? null;
    $title = t((string) ($field?->title ?? (is_scalar($name) ? $name : '')));
    if (! $word) { return $title; }
    // Whether something has been ticked off is a yes or a no as well
    $yes = ['yes' => true, 'no' => false] + ($field?->type()->is('done') ? ['filled' => true, 'empty' => false] : []);
    if (isset($yes[$word->name])) { return t('{what} is “{value}”', ['what' => $title, 'value' => $yes[$word->name] ? t('Yes') : t('No')]); }
    $called ??= static fn (string $name, mixed $value): string => $field ? $field->text($value) : (string) $value;
    $value = implode(', ', array_map(static fn ($one) => $called((string) $name, $one), array_filter((array) $wants, 'is_scalar')));
    return $title . ' ' . mb_strtolower(t((string) $word->title)) . ($word->takes === '' ? '' : ' ' . t('“{text}”', ['text' => $value]));
};
