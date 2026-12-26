<?php
namespace Collective;

/**
 * Fills the profile of the person who imports with what they had written about themselves elsewhere: only what is empty here,
 * unless they want it replaced.
 *
 *     ada()->pronouns = 'they/them'; ada()->save();
 *     $import = Idea::make('import', ['format' => 'json', 'options' => ['files' => false]], ada())->save();
 *     $import->profile(['id' => '7', 'title' => 'Ada L.', 'text' => '<p>Roses</p>', 'values' => ['pronouns' => 'she/her']])  →  'replaced'
 *     [ada()->title, ada()->text, ada()->pronouns]  →  ['Ada', '<p>Roses</p>', 'they/them']
 *     Action::run('undo_import', $import, [], ada());
 *     [ada()->title, ada()->text]  →  ['Ada', '']
 */
return function (Import $import, array $record): string {
    $person = $import->author();
    // Without a sign of whose profile it is, the name has to fit
    if (empty($record['person']['isMe']) && $import->format !== 'json' && ! Import::resembles($person, $record)) { return 'left'; }
    $isReplaced = ($import->options['again'] ?? 'skip') === 'replace';
    $values = $import->portrait($record);
    if (($record['title'] ?? '') !== '') { $values['title'] = Input::clean((string) $record['title']); }
    if (! $isReplaced) { $values = array_filter($values, static fn ($name) => in_array($person->$name, [null, '', []], true), ARRAY_FILTER_USE_KEY); }
    $isChanged = $values && $import->change($person, $values);
    $import->more($person, (array) ($record['more'] ?? []), $isReplaced);
    $person->was = array_values(array_unique([...(array) $person->was, $import->key((string) ($record['id'] ?? '')), $import->key('person ' . ($record['id'] ?? '')), ...array_filter([Import::was((string) ($record['url'] ?? ''))])]));
    $person->save();
    return $isChanged ? 'replaced' : 'same';
};
