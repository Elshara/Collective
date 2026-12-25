<?php
namespace Collective;

/**
 * Splits a text into lines.
 *
 *     $field = new Field('steps', ['type' => 'lines', 'least' => 2]);
 *     $field->read("one\n\n two ")  →  ['one', 'two']
 *     $field->read('')  →  null
 *     $field->read('one')  →  throws
 */
return function (Field $field, mixed $sent, mixed $before = null): ?array {
    $lines = [];
    foreach (is_array($sent) ? array_filter($sent, 'is_scalar') : Text::lines((string) (is_scalar($sent) ? $sent : '')) as $line) {
        $line = mb_substr(trim(\Collective_Text::clean((string) $line)), 0, 1000);
        if ($line !== '') { $lines[] = $line; }
    }
    if (! $lines) { return null; }
    if (count($lines) < (int) $field->least) { throw new Problem(t('Please enter at least {least}.', ['least' => (int) $field->least]), $field->name); }
    if (count($lines) > (int) $field->most) { throw new Problem(t('Please enter at most {most}.', ['most' => (int) $field->most]), $field->name); }
    return $lines;
};
