<?php
namespace Collective;

/**
 * Begins to take over what somebody has chosen. Small imports are finished at once.
 *
 *     Person::current(ada());
 *     $import = make('import')->bring([[archive(['a.md' => '# A', 'b.md' => '# B'])->path, 'x.zip']])->look();
 *     $outcome = Action::run('begin_import', $import, ['as_article' => 'note', 'audience' => 'me', 'files' => true, 'tags' => ['old']], ada());
 *     [$outcome->isGood(), $import->stage, $import->counts, Thing::written('A')->kind, Thing::written('A')->audience, Thing::written('A')->tags]  →  [true, 'finished', ['made' => 2], 'note', 'me', ['old']]
 *     Action::run('begin_import', $import, ['as_article' => ''], ada())->isGood()  →  false
 *     Action::run('begin_import', $import, ['as_article' => 'note'], ben())->isGood()  →  false
 *     $table = make('import')->bring([[file_called("Title,Begin,Junk\nPicnic,2027-05-01 15:00,5", 'x.csv')->path, 'x.csv']])->look();
 *     Action::run('begin_import', $table, ['kind' => 'event', 'column_0' => 'title', 'column_1' => 'time.from', 'column_2' => ''], ada());
 *     [$table->stage, $table->counts, gmdate('j.n.Y', Thing::written('Picnic')->time['from'])]  →  ['finished', ['made' => 1], '1.5.2027']
 */
return function (Thing $import, array $values, Person $person, Outcome $outcome): void {
    $allowed = Import::kinds($person);
    $isForAll = in_array('administrator', $person->rank(), true);
    $options = array_filter(['audience' => $values['audience'] ?? null, 'place' => $values['place'] ?? null, 'tags' => $values['tags'] ?? null, 'drafts' => $values['drafts'] ?? null, 'again' => $values['again'] ?? null, 'mine' => $values['mine'] ?? null, 'others' => $values['others'] ?? null,
        'whose' => $values['whose'] ?? null, 'spaces' => $values['spaces'] ?? null, 'letters' => $values['letters'] ?? null, 'roles' => $values['roles'] ?? null, 'address' => $values['address'] ?? null]) + ['files' => (bool) ($values['files'] ?? true), 'kinds' => []];
    if ($import->format === 'table') {
        $kind = Import::rowKind($import, $values);
        $options = ['kind' => $kind, 'sheet' => is_numeric($values['sheet'] ?? null) ? (int) $values['sheet'] : null, 'columns' => []] + $options;
        foreach ($values as $name => $value) { if (preg_match('/^column_(\d+)$/', (string) $name, $match)) { $options['columns'][(int) $match[1]] = (string) $value; } }
        if (! array_filter($options['columns'])) { throw new Problem(t('Please choose what is to be taken over.')); }
        // A column can say what each line is
        foreach (array_keys(Kinds::all() + $allowed) as $name) { $options['kinds'][$name] = Import::fits((string) $name, $allowed); }
        $options['kinds'] = array_filter($options['kinds']);
    } else {
        foreach ($values as $name => $value) { if (str_starts_with((string) $name, 'as_') && $value !== '' && (isset($allowed[(string) $value]) || $isForAll && isset($import->found['kind']) && 'as_' . $value === $name)) { $options['kinds'][substr((string) $name, 3)] = $value; } }
        if (! $options['kinds']) { throw new Problem(t('Please choose what is to be taken over.')); }
    }
    $import->every = Import::every((string) ($values['every'] ?? '')) ? $values['every'] : null;
    $import->next = $import->seen = null;
    $import->isWatched = true;
    $import->start($options)->work(4);
    if ($import->stage === 'running') { Job::add('work', ['work' => $import->id], 20); }
    $outcome->go = $import->url();
    $outcome->message = $import->stage === 'finished' ? t('Everything is here.') : ($import->error ?: t('The work has begun.'));
};
