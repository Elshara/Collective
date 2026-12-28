<?php
namespace Collective;

/**
 * What somebody can choose, depending on what was found.
 *
 *     Person::current(ada());
 *     $import = make('import', ['format' => 'wordpress', 'site' => 'old.example', 'found' => ['article' => 5, 'comment' => 9, 'letter' => 2], 'examples' => ['article' => [['title' => 'Roses']]], 'people' => ['ada' => ['title' => 'Ada', 'count' => 5], 'eve' => ['title' => 'Eve', 'count' => 9]]]);
 *     $fields = Action::fields(Actions::get('begin_import'), [$import]);
 *     [$fields['as_article']->default, $fields['as_article']->help, isset($fields['as_letter']), $fields['mine']->options['eve'], isset($fields['others'])]  →  ['article', 'Roses', false, 'Eve (9)', false]
 *     Person::current(cora());
 *     isset(Action::fields(Actions::get('begin_import'), [$import])['others'])  →  true
 *     $table = make('import', ['format' => 'table', 'found' => ['article' => 1]], ada())->bring([[file_called("Title,Begin\nPicnic,2027-05-01", 'x.csv')->path, 'x.csv']]);
 *     $fields = Action::fields(Actions::get('begin_import'), [$table], ['kind' => 'event']);
 *     [$fields['column_1']->title, $fields['column_1']->help, isset($fields['column_1']->options['time.from'])]  →  ['Begin', '2027-05-01', true]
 */
return function (array $ideas, array $values): array {
    $import = reset($ideas);
    if (! $import instanceof Import) { return []; }
    $person = Person::current();
    $isForAll = in_array('administrator', $person->rank(), true);
    $kinds = Import::kinds($person);
    $leave = ['' => t('Leave out')];
    $isEmpty = $isForAll && ! Db::value('SELECT 1 FROM {idea} WHERE kind NOT IN (\'person\', \'page\', \'import\', \'export\', \'tag\') LIMIT 1');
    $fields = [];
    if ($import->format === 'table') {
        $kind = Import::rowKind($import, $values);
        $chosen = ['kind' => $kind, 'sheet' => $values['sheet'] ?? $import->options['sheet'] ?? null];
        $columns = Formats::get('table')->columns($import->open(), $chosen);
        $options = $leave + Formats::get('table')->fields(...Formats::get('table')->kinds($import->open(), $chosen));
        foreach ($columns as $n => $column) {
            $fields["column_$n"] = ['type' => 'choice', 'title' => $column['title'] !== '' ? $column['title'] : t('Column {n}', ['n' => $n + 1]), 'help' => implode(' · ', $column['examples']), 'options' => $options, 'default' => $column['field'], 'literal' => true];
        }
    } else {
        $special = ['repeat' => 'Ideas of others that you have passed on', 'answer' => 'Answers to people elsewhere', 'profile' => 'Your profile', 'link' => 'Likes, follows, votes and memberships', 'settings' => 'Name, look and settings of the network'];
        $alone = ['comment', 'person', 'space', 'profile', 'link', 'settings', ...Words::KINDS];
        // Kinds of content that the other network has made itself come along
        $brought = array_column($import->examples['kind'] ?? [], 'title');
        foreach ((array) $import->found as $found => $count) {
            if ($found === 'letter' || in_array($found, ['link', 'settings', ...Words::KINDS], true) && ! isset($kinds[$found])) { continue; } // private messages stay private
            $title = isset($special[$found]) ? t($special[$found]) : (Kinds::find($found)?->called('Many') ?? $found);
            $options = in_array($found, $alone, true) ? array_intersect_key($kinds, [$found => 0]) : array_diff_key($kinds, array_flip($alone));
            if (! isset($kinds[$found]) && isset($import->found['kind']) && $isForAll && ! in_array($found, ['repeat', 'answer'], true)) { $options = [$found => t('As what it is')] + $options; }
            // An empty network can become like the other one; a living one stays as it is, unless its owner wants something else
            if ($found === 'settings' && ! $isEmpty) { $options = $leave + $options; }
            $fields["as_$found"] = ['type' => 'choice', 'title' => in_array($found, ['profile', 'settings'], true) ? $title : $title . ' (' . Text::number($count) . ')', 'help' => implode(' · ', array_filter(array_column($import->examples[$found] ?? [], 'title'))), 'options' => $options + $leave, 'default' => $found === 'settings' && ! $isEmpty ? '' : (isset($options[$found]) ? $found : Import::fits($found, $kinds)), 'literal' => true];
        }
    }
    $hasPeople = isset($import->found['person']) || ($kind ?? '') === 'person';
    if ($hasPeople && $isForAll) { $fields['letters'] = ['type' => 'yes', 'title' => 'Send everybody an e-mail with a link for choosing a password', 'default' => true]; }
    if (isset($import->found['person']) && in_array('owner', $person->rank(), true)) { $fields['roles'] = ['type' => 'yes', 'title' => 'Moderators and administrators keep their roles', 'help' => 'Only if you know them, and trust the file', 'default' => false]; }
    $people = array_slice(array_filter((array) $import->people, static fn ($one) => empty($one['isMe'])), 0, 40, true);
    if ($people && ! ($hasPeople && $isForAll)) {
        $fields['mine'] = ['type' => 'choices', 'title' => $isForAll ? 'Who of these are you?' : 'Which of these are you?', 'help' => $isForAll ? '' : 'What others have written is left out, because it belongs to them', 'literal' => true, 'options' => array_map(static fn ($one) => "$one[title] (" . Text::number($one['count']) . ')', $people),
            'default' => (count((array) $import->people) === 1 ? array_keys($people) : array_keys(array_filter($people, static fn ($one, $who) => Import::resembles($person, $one + ['name' => (string) $who]), ARRAY_FILTER_USE_BOTH))) ?: null, 'required' => ! $isForAll];
        if ($isForAll) {
            $fields['others'] = ['type' => 'choice', 'title' => 'And what everybody else has made?', 'default' => 'members', 'options' => ['members' => 'Under their names; members are recognised by their e-mail address', 'accounts' => 'Make accounts for everybody with an e-mail address', 'mine' => 'Under my name', 'leave' => 'Leave out']];
        }
    }
    if ($import->web) {
        $fields['whose'] = ['type' => 'choice', 'title' => 'Whose texts are these?', 'default' => 'mine', 'options' => ['mine' => 'Mine, or I may publish them: take them over as they are', 'others' => 'Somebody else’s: only the title, a few sentences and the link']];
        $fields['every'] = ['type' => 'choice', 'title' => 'Look for new entries', 'default' => 'never', 'options' => ['never' => 'Never', 'hour' => 'Every hour', 'day' => 'Every day', 'week' => 'Every week']];
    }
    if ($import->format === 'ghost') { $fields['address'] = ['type' => 'web', 'title' => 'Address of the old website', 'help' => 'The pictures are fetched from there']; }
    if ($import->spots && $import->format !== 'table') { $fields['spaces'] = ['type' => 'choice', 'title' => 'Groups, channels and boards', 'help' => implode(' · ', array_slice(array_keys((array) $import->spots), 0, 12)), 'default' => 'tags', 'options' => ['tags' => 'They become tags'] + (isset($kinds['space']) ? ['make' => 'They become spaces of their own'] : []) + ['leave' => 'Leave out']]; }
    $fields['audience'] = ['type' => 'audience', 'title' => 'Who can see it?', 'help' => 'What only some could see before stays with them'] + (Setting::get('privacy') === 'chosen' ? ['isAsked' => true, 'required' => true] : ['default' => 'everyone']);
    $fields['files'] = ['type' => 'yes', 'title' => 'Take over pictures and other files as well', 'default' => true];
    $more = ['place' => ['type' => 'place', 'title' => 'Put everything into this space or album'], 'tags' => ['type' => 'tags', 'title' => 'Tags for everything'], 'drafts' => ['type' => 'yes', 'title' => 'Keep everything as a draft at first'],
        'again' => ['type' => 'choice', 'title' => 'What is here already', 'default' => 'skip', 'options' => ['skip' => 'Stays as it is', 'replace' => 'Is replaced']]];
    if ($import->format === 'table' && isset($kinds['space'])) { $more['spaces'] = ['type' => 'choice', 'title' => 'If a line names a space that does not exist', 'default' => 'tags', 'options' => ['tags' => 'Its name becomes a tag', 'make' => 'The space is made', 'leave' => 'Leave out']]; }
    return Field::list($fields + array_map(static fn ($facts) => $facts + ['group' => 'More'], $more));
};
