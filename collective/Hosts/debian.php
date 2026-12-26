<?php
return ['title' => 'Debian or Ubuntu', 'order' => 6, 'names' => ['dom' => 'xml', 'xmlreader' => 'xml', 'simplexml' => 'xml', 'pdo_sqlite' => 'sqlite3', 'pdo_mysql' => 'mysql'], 'fits' => static fn (): bool => PHP_BINDIR === '/usr/bin' && @is_file('/etc/debian_version'),
    'version' => 'On the server, install PHP {version}, for example with the packages from deb.sury.org.',
    'part' => 'On the server, enter this, and then restart PHP: sudo apt install php{here}-{name}',
    'limit' => 'On the server, set “{name}” to {value} in the file {file}, and then restart PHP.',
    'cron' => 'On the server, enter “crontab -e” and add the line below.',
    'base' => 'On the server, install MariaDB with “sudo apt install mariadb-server”, and create a database and its user with “sudo mariadb”.',
    'certificate' => 'On the server, “certbot” gets a free certificate and renews it: sudo apt install certbot',
];
