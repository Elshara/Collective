<?php
namespace Collective;

/**
 * Checks the answers that have been ticked.
 *
 *     $field = new Field('days', ['type' => 'choices', 'options' => ['mo' => 'Monday', 'tu' => 'Tuesday'], 'most' => 1]);
 *     $field->read(['mo'])  →  ['mo']
 *     $field->read('')  →  null
 *     $field->read(['mo', 'tu'])  →  throws
 *     $field->read(['su'])  →  throws
 */
return function (Field $field, mixed $sent, mixed $before = null): ?array {
    $values = [];
    foreach (is_string($sent) ? preg_split('/\s*[,;\n]\s*/', $sent) : (array) $sent as $one) {
        $one = (Fields::get('choice')->part('read'))($field, $one, in_array($one, (array) $before, true) ? $one : null);
        if ($one !== null) { $values[$one] = $one; }
    }
    if ($field->most && count($values) > $field->most) { throw new Problem(t('Please choose at most {most}.', ['most' => (int) $field->most]), $field->name); }
    return $values ? array_values($values) : null;
};
