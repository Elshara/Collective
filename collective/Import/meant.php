<?php
namespace Collective;

/**
 * Finds the ideas that a value of a record means. Numbers and addresses mean what has come along, names mean whom and what
 * one knows here. A name that nobody knows is noted under $title, unless there is none.
 *
 *     $import = Idea::make('import', ['format' => 'table', 'site' => 'old.example'], ada()); $field = new Field('helpers', ['type' => 'people']);
 *     $import->meant($field, 'Ben, @cora, Nobody', 'Dig') === [ben()->id, cora()->id]  →  true
 *     $import->meant($field, ['https://old.example/@ben', '@ben']) === [ben()->id]  →  true
 *     array_column($import->remarks, 'what')  →  ['Dig']
 */
return function (Import $import, Field $field, mixed $value, string $title = ''): array {
    $found = [];
    foreach (is_array($value) ? $value : ($field->many ? preg_split('/\s*[,;\n]\s*/', (string) $value, -1, PREG_SPLIT_NO_EMPTY) : [$value]) as $one) {
        if (! is_scalar($one) || (string) $one === '') { continue; }
        if ($import->format === 'json' || preg_match('~^https?://~', (string) $one)) { $found[] = $import->earlier((string) $one)?->id; continue; }
        try { array_push($found, ...array_values((array) $field->read($field->many ? [$one] : $one))); }
        catch (Problem $problem) { if ($title !== '') { $import->remark($title, t((string) $field->title) . ': ' . $problem->getMessage()); } }
    }
    return array_values(array_unique(array_filter($found)));
};
