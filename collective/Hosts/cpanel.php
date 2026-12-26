<?php
return ['title' => 'cPanel', 'order' => 2, 'fits' => static fn (): bool => str_contains(PHP_BINDIR, '/opt/cpanel/') || @is_dir('/usr/local/cpanel'),
    'version' => 'In cPanel, open “MultiPHP Manager” or “Select PHP Version”, and choose PHP {version}.',
    'part' => 'In cPanel, open “Select PHP Version”, then “Extensions”, and tick “{name}”. If there is no such page, ask your host to switch it on.',
    'limit' => 'In cPanel, open “MultiPHP INI Editor”, or “Select PHP Version” and then “Options”, and set “{name}” to {value}.',
    'cron' => 'In cPanel, open “Cron Jobs” and choose “Once Per Five Minutes”.',
    'base' => 'In cPanel, the “Database Wizard” creates a database and its user. Give the user all privileges.',
    'certificate' => 'In cPanel, open “SSL/TLS Status” and choose “Run AutoSSL”.',
    'address' => 'In cPanel, open “Domains”, choose “Create A New Domain” and enter {address}. As its document root, enter {folder}',
];
