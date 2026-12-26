<?php
namespace Collective;

/**
 * Reads a value that consists of parts, as a program sends it or as text in JSON. Only plain values can be in it: texts,
 * numbers, yes and no, and lists of them.
 *
 *     (new Field('fields', ['type' => 'structure']))->read('[{"name": "size", "type": "number"}]')  →  [['name' => 'size', 'type' => 'number']]
 *     (new Field('fields', ['type' => 'structure']))->read([['name' => "si\0ze", 'least' => 3]])  →  [['name' => 'size', 'least' => 3]]
 *     (new Field('fields', ['type' => 'structure']))->read('')  →  null
 *     (new Field('fields', ['type' => 'structure']))->read('{"name":')  →  throws
 */
return function (Field $field, mixed $sent, mixed $before = null): ?array {
    if (is_string($sent)) {
        if (trim($sent) === '') { return null; }
        $sent = json_decode($sent, true, 24);
        if (! is_array($sent)) { throw new Problem(t('This cannot be read. Is a bracket or a comma missing?'), $field->name); }
    }
    $count = 0;
    $clean = static function (mixed $value, int $depth) use (&$clean, &$count): mixed {
        if (is_array($value)) {
            if ($depth > 20) { return null; }
            $list = [];
            foreach ($value as $name => $one) { if (++$count > 20000) { break; } $list[is_int($name) ? $name : mb_substr(Input::clean($name), 0, 200)] = $clean($one, $depth + 1); }
            return $list;
        }
        return is_string($value) ? mb_substr(str_replace("\0", '', $value), 0, 200000) : (is_scalar($value) ? $value : null);
    };
    return $clean((array) $sent, 0) ?: null;
};
