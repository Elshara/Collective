<?php
namespace Collective;

/**
 * Reads a key, or several that are pressed together, and writes them in the same way each time.
 *
 *     $field = new Field('keys', ['type' => 'keys']);
 *     [$field->read('g'), $field->read('alt shift g'), $field->read('Shift + Alt + 1'), $field->read('strg-alt-f4'), $field->read('')]  →  ['G', 'Alt+Shift+G', 'Alt+Shift+1', 'Ctrl+Alt+F4', null]
 *     $field->read('banana')  →  throws
 *
 * What a key does everywhere, or what the browser and the letters of the menus need, stays theirs.
 *
 *     $field->read('N')  →  throws
 *     $field->read('Alt+F')  →  throws
 *     $field->read('Ctrl+C')  →  throws
 */
return function (Field $field, mixed $sent, mixed $before = null): ?string {
    $text = is_scalar($sent) ? trim((string) $sent) : '';
    if ($text === '') { return null; }
    $parts = preg_split('/\s*[+\s-]\s*/u', mb_strtoupper($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $names = ['CTRL' => 'Ctrl', 'CONTROL' => 'Ctrl', 'STRG' => 'Ctrl', 'ALT' => 'Alt', 'OPTION' => 'Alt', 'SHIFT' => 'Shift', 'UMSCHALT' => 'Shift'];
    $with = array_values(array_intersect(['Ctrl', 'Alt', 'Shift'], array_map(static fn ($part) => $names[$part] ?? '', $parts)));
    $keys = array_values(array_filter($parts, static fn ($part) => ! isset($names[$part])));
    if (count($keys) !== 1 || ! preg_match('/^(\p{Lu}|\p{Lo}|\d|F\d{1,2})$/uD', $keys[0])) { throw new Problem(t('One letter, one number or F1 to F12, by itself or together with Alt, Ctrl and Shift: such as G, or Alt+Shift+G.'), $field->name); }
    $all = implode('+', [...$with, $keys[0]]);
    $known = array_search($all, Menu::keys(), true);
    if ($known !== false) { throw new Problem(t('“{key}” is “{title}” already.', ['key' => $all, 'title' => (string) Menu::at()->means((string) $known)]), $field->name); }
    if (! $with && in_array($all, Menu::taken(), true)) { throw new Problem(t('“{key}” does something on many pages already: see Help › Functions › Keys.', ['key' => $all]), $field->name); }
    if (count($with) === 1 && ! preg_match('/^F\d/', $keys[0]) || $with === [] && in_array($all, ['F1', 'F5', 'F6', 'F10', 'F11', 'F12'], true)) { throw new Problem(t('“{key}” belongs to the browser, or to the menus. With two of Alt, Ctrl and Shift, it works everywhere: {other}.', ['key' => $all, 'other' => 'Alt+Shift+' . $keys[0]]), $field->name); }
    return $all;
};
