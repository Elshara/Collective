<?php
namespace Collective;

/**
 * Returns the heading under which a question is folded away, or nothing if it stands with the others. What has to be answered, and has
 * no answer to begin with, is never folded.
 *
 *     $folds = static fn (array $facts) => (new Field('note', $facts))->folds();
 *     [$folds([]), $folds(['group' => 'More']), $folds(['group' => 'More', 'required' => true]), $folds(['group' => 'More', 'required' => true, 'default' => 'x'])]  →  ['', 'More', '', 'More']
 *     $folds(['group' => 'More', 'isNeeded' => true])  →  ''
 */
return function (Field $field): string {
    // A draft may be unfinished: what is needed before others see it is "isNeeded" there
    return ($field->required || $field->isNeeded) && $field->default === null ? '' : (string) $field->group;
};
