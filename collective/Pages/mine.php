<?php
namespace Collective;

/** What the button "Manage" opens: what somebody has saved, by what it is. Each leads to a list in which it can be changed, one by one or several at once. */
return ['title' => 'Manage', 'ask' => 'What do you want to change?', 'about' => 'Choose what you want to change', 'icon' => 'layers', 'who' => ['member'], 'pops' => true, 'show' => static function (Page $page): Html {
    $person = Person::current();
    $used = Kind::used();
    $counts = [];
    $drafts = 0;
    foreach ($used ? Db::all('SELECT kind, state, COUNT(*) AS n FROM {idea} WHERE person = ? AND parent = 0 AND state <> \'deleted\' AND kind IN (' . Db::marks(array_keys($used)) . ') GROUP BY kind, state', [$person->id, ...array_keys($used)]) : [] as $row) {
        $counts[$row['kind']] = ($counts[$row['kind']] ?? 0) + (int) $row['n'];
        if ($row['state'] === 'draft') { $drafts += (int) $row['n']; }
    }
    $tiles = $drafts ? [['/me?states%5B%5D=draft', t('Not finished yet'), 'pencil', Text::number($drafts)]] : [];
    if (count($counts) > 1) { $tiles[] = ['/me', t('Everything of mine'), 'layers', Text::number(array_sum($counts))]; }
    foreach (array_intersect_key($used, $counts) as $name => $kind) { $tiles[] = ["/me?kinds%5B%5D=$name", $kind->called('Section'), $kind->icon, Text::number($counts[$name])]; }
    $built = Find::kind(array_keys(array_filter(Kinds::all(), static fn ($kind) => $kind->group === 'building')), ['person' => $person->id, 'states' => ['public', 'draft', 'hidden']])->count();
    if ($built) { $tiles[] = ['/me?tab=built', t('My templates and buttons'), 'layout-template', Text::number($built)]; }
    if ($ways = count(View::own($person))) { $tiles[] = ['/me?tab=views', t('How I see things'), 'eye', Text::number($ways)]; }
    if (in_array('moderator', $person->rank(), true)) {
        if ($waiting = count(array_filter(Network::tasks($person), static fn ($task) => $task[3] === 1))) { $tiles[] = ['/manage/reports', t('Reports and approvals'), 'flag', Text::number($waiting)]; }
        if ($used) { $tiles[] = ['/manage/content', t('What others have made'), 'users']; }
        $tiles[] = ['/manage/people', Kinds::get('person')->called('Section'), 'user'];
    }
    return Talk::pop($page, $tiles ? Talk::tiles($tiles) : Html::p(t('You have not saved anything yet. “Add” is the way to begin.')),
        Talk::besides([t('What I have done, and take it back') => '/me?tab=history', t('Import') => '/import', t('Export') => '/export']));
}];
