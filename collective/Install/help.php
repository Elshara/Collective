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
        $lines[] = $say($name, t((string) $field->title), match (true) {
            $name === 'password' => t('Without it, one is made up and shown once.'),
            $field->type()->is('pick') => t('One of these: {list}.', ['list' => implode(', ', array_keys($field->options()))]),
            $field->default === null, $field->default === '' => '',
            default => t('Usually {value}.', ['value' => (string) $field->default]),
        });
    }
    $lines[] = $say('url', t('Address of the website'));
    $lines[] = $say('cron', t('This server wakes the network every five minutes'));
    $lines[] = '';
    $lines[] = t('Each can also be a variable of the environment, such as COLLECTIVE_NAME. A database is recognised in DATABASE_URL.');
    $lines[] = '';
    $lines[] = t('Later, “php install.php repair” helps if the network has moved, if nobody can sign in, or if the database has changed.');
    return implode("\n", $lines);
};
