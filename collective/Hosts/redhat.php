<?php
return ['title' => 'Red Hat, Alma, Rocky or Fedora', 'like' => 'debian', 'order' => 7, 'names' => ['dom' => 'xml', 'xmlreader' => 'xml', 'simplexml' => 'xml', 'pdo_sqlite' => 'pdo', 'pdo_mysql' => 'mysqlnd', 'curl' => 'common'], 'fits' => static fn (): bool => PHP_BINDIR === '/usr/bin' && @is_file('/etc/redhat-release'),
    'version' => 'On the server, install PHP {version}, for example with the packages from rpms.remirepo.net.',
    'part' => 'On the server, enter this, and then restart PHP: sudo dnf install php-{name}',
    'base' => 'On the server, install MariaDB with “sudo dnf install mariadb-server”, and create a database and its user with “sudo mariadb”.',
    'certificate' => 'On the server, “certbot” gets a free certificate and renews it: sudo dnf install certbot',
];
