<?php
namespace Collective;

/**
 * Founds a network of 2008 in a database that has its tables already: its name, the account of its owner, its time zone. Its
 * own steps come afterwards, on its own pages. An answer that does not fit is a problem.
 *
 * test/install.php sets one up, and test/site/run.php uses it as its members do.
 */
return function (array $values): void {
    $problems = \Collective_Installer::found(['name' => $values['name'], 'owner' => $values['owner'], 'email' => $values['email'], 'password' => $values['password'], 'timezone' => $values['time_zone'] ?? 'UTC']);
    foreach ($problems as $field => $text) { throw new Problem(strip_tags($text), $field); }
};
