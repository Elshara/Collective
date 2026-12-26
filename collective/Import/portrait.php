<?php
namespace Collective;

/**
 * Returns what a record says about a person, as the values of a profile here.
 *
 *     $import = Import::open(cora(), ['web' => 'https://old.example/'])->set(['format' => 'json', 'options' => []]);  →  throws
 *     $import = Thing::make('import', ['format' => 'json', 'options' => ['files' => false]], cora());
 *     $import->portrait(['text' => "I grow roses\n\nand bees", 'format' => 'plain', 'values' => ['pronouns' => 'she/her', 'country' => 'Italy', 'nonsense' => 1]])  →  ['pronouns' => 'she/her', 'country' => 'IT', 'text' => '<p>I grow roses</p><p>and bees</p>']
 */
return function (Import $import, array $record): array {
    $fields = Field::asked('person');
    $values = [];
    foreach ((array) ($record['values'] ?? []) as $name => $value) {
        if (! isset($fields[$name]) || $value === '' || $value === null || $value === []) { continue; }
        try { $values[$name] = $fields[$name]->type()->is('files') ? $import->file(Import::sources($value)[0] ?? []) : $fields[$name]->read($value); }
        catch (Problem $problem) { $import->remark((string) ($record['title'] ?? ''), $problem->getMessage()); }
    }
    foreach ((array) ($record['files'] ?? []) as $file) { if (in_array($file['field'] ?? '', ['avatar', 'cover'], true)) { $values[$file['field']] ??= $import->file($file); } }
    if (trim((string) ($record['text'] ?? '')) !== '') { $values['text'] = $import->text($record); }
    if (! empty($record['tags'])) { $values['tags'] = $fields['tags']->read((array) $record['tags']); }
    return array_filter($values, static fn ($value) => $value !== null && $value !== '' && $value !== []);
};
