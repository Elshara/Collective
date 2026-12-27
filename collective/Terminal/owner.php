<?php
namespace Collective;

/**
 * Returns the person as whom a command is given: the owner, because whoever can use the terminal has the whole network in
 * their hands anyway, or somebody else whose name is said.
 *
 *     Setting::set('owner', olivia()->name);
 *     [Terminal::owner()->id === olivia()->id, Terminal::owner('ada')->id === ada()->id]  →  [true, true]
 *     Terminal::owner('nobody-knows')  →  throws
 */
return function (string $name = ''): Person {
    $person = Idea::called('person', $name === '' ? (string) Setting::get('owner') : ltrim($name, '@'));
    if (! $person instanceof Person || $person->origin !== '' || $person->state === 'deleted') { throw new Problem($name === '' ? t('This network has no owner. “php install.php repair --password” helps.') : t('There is no member “{name}”.', ['name' => $name])); }
    return $person;
};
