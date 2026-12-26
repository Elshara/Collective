<?php
namespace Collective;

/**
 * Returns the answers from which people choose: value => title.
 *
 *     (new Field('size', ['type' => 'choice', 'options' => ['s' => 'Small', 'l' => 'Large']]))->options()  →  ['s' => 'Small', 'l' => 'Large']
 *     (new Field('size', ['type' => 'choice', 'options' => ['Small', 'Large']]))->options()  →  ['Small' => 'Small', 'Large' => 'Large']
 *     (new Field('size', ['type' => 'choice', 'options' => "s = Small\nl = Large"]))->options()  →  ['s' => 'Small', 'l' => 'Large']
 *
 * Titles that people have written, such as those of their albums, are "literal": they are not translated.
 *
 *     (new Field('where', ['type' => 'choice', 'options' => [25 => 'Plan = B'], 'literal' => true]))->options()  →  [25 => 'Plan = B']
 */
return function (Field $field): array {
    $given = $field->options ?? [];
    if ($given instanceof \Closure) { $given = $given(); }
    if (is_string($given)) { $given = Text::lines($given); }
    $isList = array_is_list($given);
    $options = [];
    foreach ($given as $value => $title) {
        // In a list, each entry says both: "s = Small", or the title alone
        if ($isList) { [$value, $title] = preg_match('/^([\w-]+)\s*=\s*(.+)$/u', (string) $title, $part) ? [$part[1], $part[2]] : [(string) $title, $title]; }
        $options[$value] = $field->literal ? (string) $title : t((string) $title);
    }
    return $options;
};
