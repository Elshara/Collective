<?php
namespace Collective;

/**
 * Returns the forms that a word has: those of a noun, or those of an action. An action has some of both, if there is a
 * word for what it leaves behind: a like, a vote.
 *
 *     array_slice(array_keys(Name::forms(Kinds::get('photo'))), 0, 6)  →  ['one', 'many', 'section', 'also', 'a', 'the']
 *     array_slice(array_keys(Name::forms(Actions::get('share'))), 0, 4)  →  ['do', 'doing', 'does', 'did']
 */
return function (Word $word): array {
    $sort = $word->folder === 'Actions' ? 'verb' : 'noun';
    $forms = array_filter(Names::all(), static fn ($name) => in_array($sort, (array) $name->of, true));
    uasort($forms, static fn ($a, $b) => $a->order <=> $b->order);
    return $forms;
};
