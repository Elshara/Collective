<?php
namespace Collective;

/**
 * Explains the command in the terminal.
 *
 *     $help = Install::help(Install::fields());
 *     [str_contains($help, '--name'), str_contains($help, 'COLLECTIVE_NAME')]  →  [true, true]
 */
return function (array $fields): string {
    $lines = [t('Sets up the network. Without anything behind it, it asks four questions.'), '', '  php install.php', '  php install.php --name="Garden Friends" --owner="Ada Lovelace" --email=ada@example.com --url=https://garden.example', '', t('What can stand behind it:')];
    $say = static fn (string $name, string $title, string $about = '') => '  ' . str_pad('--' . strtr($name, '_', '-'), 14) . $title . (preg_match('/[.?!]$/', $title) ? '' : '.') . ($about === '' ? '' : " $about");
    foreach ($fields as $name => $field) {
        // Whoever installs it can ask for all other questions later; here one line is enough for each
        $lines[] = $say($name, Field::explained(new Field($name, array_diff_key($field->facts, ['help' => 0, 'required' => 0]))), $name === 'password' ? t('Without it, one is made up and shown once.') : '');
    }
    $lines[] = $say('url', t('Address of the website'));
    $lines[] = $say('cron', t('This server wakes the network every five minutes'));
    $lines[] = '  ' . str_pad('--edition=2008', 15) . t('Sets up the original of 2008 instead of the new edition.');
    $lines[] = '';
    $lines[] = t('Each can also be a variable of the environment, such as COLLECTIVE_NAME. A database is recognised in DATABASE_URL.');
    $lines[] = '';
    $lines[] = t('Later, “php install.php repair” helps if the network has moved, if nobody can sign in, or if the database has changed.');
    return implode("\n", $lines);
};
