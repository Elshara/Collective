<?php
namespace Collective;

/**
 * Checks a number. Commas and points are understood the way people write them.
 *
 *     $field = new Field('seats', ['type' => 'number', 'least' => 1, 'most' => 5000]);
 *     $field->read('12')  →  12
 *     $field->read('1,5')  →  1.5
 *     $field->read('1.234,5')  →  1234.5
 *     $field->read('1,234')  →  1234
 *     $field->read('')  →  null
 *     $field->read('0')  →  throws
 *     $field->read('many')  →  throws
 */
return function (Field $field, mixed $sent, mixed $before = null): int|float|null {
    if (is_int($sent) || is_float($sent)) { $number = $sent; }
    else {
        $text = is_string($sent) ? str_replace([' ', "\u{a0}", "'"], '', trim($sent)) : '';
        if ($text === '') { return null; }
        if (str_contains($text, ',') && str_contains($text, '.')) { $text = strrpos($text, ',') > strrpos($text, '.') ? strtr($text, ['.' => '', ',' => '.']) : str_replace(',', '', $text); }
        elseif (preg_match('/^[+-]?\d{1,3}(,\d{3})+$/', $text)) { $text = str_replace(',', '', $text); }
        $text = str_replace(',', '.', $text);
        if (! preg_match('/^[+-]?(\d{1,15}(\.\d{0,10})?|\.\d{1,10})$/', $text)) { throw new Problem(t('Please enter a number.'), $field->name); }
        $number = str_contains($text, '.') ? (float) $text : (int) $text;
        if (is_float($number) && floor($number) === $number && abs($number) < 1e15) { $number = (int) $number; }
    }
    if ($field->least !== null && $number < $field->least) { throw new Problem(t('The number must be at least {least}.', ['least' => $field->least]), $field->name); }
    if ($field->most !== null && $number > $field->most) { throw new Problem(t('The number must be at most {most}.', ['most' => $field->most]), $field->name); }
    return $number;
};
