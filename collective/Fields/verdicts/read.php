<?php
namespace Collective;

/**
 * Keeps the verdicts that say something.
 *
 *     (new Field('rules', ['type' => 'verdicts', 'of' => 'photo']))->read(['pin' => 'allow', 'like' => '', 'nonsense' => 'allow', 'edit' => 'perhaps'])  →  ['pin' => 'allow']
 */
return function (Field $field, mixed $sent, mixed $before = null): array {
    $offered = Rule::actions((string) $field->of, (bool) $field->place);
    return array_filter((array) $sent, static fn ($verdict, $action) => isset($offered[$action]) && in_array($verdict, ['allow', 'never'], true), ARRAY_FILTER_USE_BOTH);
};
