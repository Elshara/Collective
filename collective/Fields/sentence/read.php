<?php
namespace Collective;

/**
 * Checks what has been put into the blanks: name => value, without those that are still open. If there is only one blank,
 * a simple text is enough.
 *
 *     $field = new Field('said', ['type' => 'sentence', 'says' => 'I like {{flower}} and ran {{how much: km*}}']);
 *     $field->read(['flower' => ' Roses ', 'km' => '5'])  →  ['flower' => 'Roses', 'km' => 5]
 *     $field->read(['flower' => 'Roses'])  →  throws
 *     $field->read(['km' => 'far'])  →  throws
 *     (new Field('said', ['type' => 'sentence', 'says' => 'I like ___']))->read('roses')  →  ['1' => 'roses']
 *     (new Field('said', ['type' => 'sentence', 'says' => 'I like ___']))->read(['1' => ''])  →  null
 */
return function (Field $field, mixed $sent, mixed $before = null): ?array {
    $fields = Sentence::fields((string) $field->says, $field->sentence);
    if (is_scalar($sent) && count($fields) === 1) { $sent = [array_key_first($fields) => $sent]; }
    $said = [];
    foreach ($fields as $name => $blank) {
        try { $value = $blank->read(is_array($sent) ? ($sent[$name] ?? null) : null); }
        catch (Problem $problem) { throw new Problem($blank->title . ': ' . $problem->getMessage(), $field->name); }
        if ($value !== null && $value !== '') { $said[$name] = $value; }
        elseif ($blank->required) { throw new Problem(t('Please fill in: {blank}', ['blank' => $blank->title]), $field->name); }
    }
    return $said ?: null;
};
