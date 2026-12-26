<?php
namespace Collective;

/** The result of a formula with the values that are in a form at the moment. */
return ['title' => 'Result of a formula', 'isData' => true, 'who' => ['member'], 'show' => static function (Page $page): array {
    $values = array_map(static fn ($value) => is_string($value) && is_numeric(strtr($value, ',', '.')) ? (float) strtr($value, ',', '.') : (is_string($value) && strtotime($value) ? strtotime($value) : 0), array_slice((array) ($_POST['values'] ?? []), 0, 50));
    $result = Formula::result(Input::text('formula'), $values);
    return ['result' => $result === null ? null : Text::number($result)];
}];
