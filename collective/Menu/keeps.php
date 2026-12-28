<?php
namespace Collective;

/**
 * Returns what somebody needs who looks after the network, as entries for the menu: what waits for them, who is here and what they may do, what has
 * happened, what comes in and goes out, and the version.
 *
 *     Person::current(olivia());
 *     array_slice(array_column(Menu::keeps(), 'address'), 0, 3)  →  ['/manage/people', '/manage/kinds', '/manage/roles']
 *     Person::current(ada());
 *     Menu::keeps()  →  []
 *     Person::current(person_called('dina', 'moderator'));
 *     in_array('/manage/roles', array_column(Menu::keeps(), 'address'), true)  →  false
 */
return function (): array {
    $person = Person::current();
    if (! in_array('moderator', $person->rank(), true)) { return []; }
    $isAdministrator = in_array('administrator', $person->rank(), true);
    $waiting = count(array_filter(Network::tasks($person), static fn ($task) => $task[3] === 1));
    return array_values(array_filter([
        $waiting ? ['title' => t('What waits for a decision'), 'address' => '/manage/reports', 'icon' => 'flag', 'says' => Text::number($waiting)] : null,
        ['title' => Kinds::get('person')->called('Section'), 'address' => '/manage/people', 'icon' => 'users', 'says' => Text::number(Find::kind('person', ['states' => ['public', 'waiting', 'hidden']], $person)->count())],
        $isAdministrator && ($ready = count(Kind::library())) ? ['title' => t('Ready-made formats'), 'address' => '/manage/kinds', 'icon' => 'shapes', 'says' => Text::count($ready, 'one on the shelf', '{n} on the shelf')] : null,
        $isAdministrator ? ['title' => t('Roles'), 'address' => '/manage/roles', 'icon' => 'shield', 'says' => t('who may do what')] : null,
        $isAdministrator ? ['title' => t('All settings'), 'address' => '/manage/settings', 'icon' => 'settings'] : null,
        ['title' => t('Everything that has been made'), 'address' => '/manage/content', 'icon' => 'files'],
        ['title' => t('What has happened'), 'address' => '/manage/history', 'icon' => 'history'],
        $isAdministrator ? ['title' => t('Take something in'), 'address' => '/import', 'icon' => 'upload', 'says' => t('from a file or from another network')] : null,
        $isAdministrator ? ['title' => t('Take everything along'), 'address' => '/export', 'icon' => 'download'] : null,
        ['title' => t('The network at a glance'), 'address' => '/manage/overview', 'icon' => 'gauge', 'says' => t('numbers, and all its pages')],
        $person->may('update') ? ['title' => t('Version {version}', ['version' => strtok(COLLECTIVE_VERSION, '+')]), 'address' => '/manage/news', 'icon' => 'sparkles', 'says' => t('what is new, and updates')] : null,
    ]));
};
