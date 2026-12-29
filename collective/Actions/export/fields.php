<?php
namespace Collective;

/**
 * What a person can choose: what is to be taken along, if it is not a list or some marked ideas, and in which form.
 *
 *     array_keys(Action::fields(Actions::get('export'), [], []))  →  ['what', 'format', 'files', 'answers', 'kinds', 'since', 'until', 'every']
 *     isset(Action::fields(Actions::get('export'), [], ['about' => '1,2'])['what'])  →  false
 */
return function (array $ideas, array $values): array {
    $person = Person::current();
    $choice = Export::choice($values);
    $isGiven = isset($choice['ids']) || isset($choice['view']);
    $kinds = Export::kinds($person, $choice);
    $formats = Export::formats($isGiven ? $kinds : []);
    $isKeeper = in_array('administrator', $person->rank(), true);
    $fields = [];
    if (! $isGiven) {
        $what = ['mine' => t('Everything that I have made'), 'saved' => t('What I have saved')];
        foreach (Db::all('SELECT t.id, t.title FROM {idea} t WHERE t.kind = \'space\' AND t.state <> \'deleted\' AND (t.person = ? OR t.id IN (SELECT target FROM {link} WHERE source = ? AND relation = \'member\' AND value = \'host\')) ORDER BY t.title LIMIT 50', [$person->id, $person->id]) as $space) { $what["place:$space[id]"] = t('Everything in {space}', ['space' => $space['title']]); }
        if ($isKeeper) { $what['network'] = t('The whole network'); }
        $fields['what'] = ['type' => 'pick', 'title' => 'What do you want to take along?', 'why' => 'Only what you choose here comes along.', 'isAsked' => true, 'options' => $what, 'literal' => true, 'default' => 'mine'];
    }
    $fields['format'] = ['type' => 'pick', 'title' => 'In which form?', 'why' => 'It has to suit the program that is to read it.', 'isAsked' => true, 'required' => true, 'first' => 6, 'default' => array_key_first($formats), 'literal' => true, 'options' => array_map(static fn ($word) => $word->called('One'), $formats), 'explains' => array_map(static fn ($word) => t((string) $word->about), $formats), 'icons' => array_map(static fn ($word) => (string) $word->icon, $formats)];
    $fields['files'] = ['type' => 'yes', 'title' => 'With pictures and other files', 'ask' => 'Do you want the pictures and other files with it?', 'default' => true];
    $fields['answers'] = ['type' => 'yes', 'title' => 'With what others have commented', 'ask' => 'Do you want what others have commented with it?', 'default' => false];
    if ($isKeeper) { $fields['mails'] = ['type' => 'yes', 'title' => 'With the e-mail addresses of the members', 'ask' => 'Do you want the e-mail addresses of the members with it?', 'help' => 'Only for moving to another place, which recognises people by them. Treat the file with care', 'default' => false]; }
    $used = array_filter(array_diff_key(Kind::used() + ['comment' => 1], array_flip(Export::LEFT)), static fn ($kind) => Kinds::exists($kind), ARRAY_FILTER_USE_KEY);
    $more = [];
    if (! isset($choice['ids'])) {
        if (! isset($choice['view'])) { $more['kinds'] = ['type' => 'choices', 'title' => 'Only these', 'ask' => 'Only some kinds of content?', 'help' => 'Mark nothing to take all of them along', 'literal' => true, 'options' => array_combine(array_keys($used), array_map(static fn ($kind) => Kinds::get($kind)->called('Many'), array_keys($used)))]; }
        $more['since'] = ['type' => 'date', 'title' => 'From', 'ask' => 'From which day on?']; $more['until'] = ['type' => 'date', 'title' => 'Until', 'ask' => 'Until which day?'];
        $more['every'] = ['type' => 'choice', 'title' => 'Make it anew', 'ask' => 'How often shall it be made anew?', 'help' => 'The newest copy waits for you here', 'default' => 'never', 'options' => ['never' => 'Never', 'day' => 'Every day', 'week' => 'Every week', 'month' => 'Every month']];
    }
    return Field::list($fields + array_map(static fn ($facts) => $facts + ['group' => 'More'], $more));
};
