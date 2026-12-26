<?php
return ['title' => 'Docker', 'order' => 5, 'names' => ['dom' => '', 'xmlreader' => '', 'simplexml' => '', 'openssl' => '', 'pdo_sqlite' => ''], 'fits' => static fn (): bool => @is_file('/.dockerenv'),
    'version' => 'Build the container from an image with PHP {version}, such as php:{version}-apache.',
    'part' => 'The container that comes with the program has “{name}”. In one of your own, add this line to the Dockerfile and build it again: RUN docker-php-ext-install {name}',
    'limit' => 'Set “{name}” to {value} in a file in /usr/local/etc/php/conf.d/ of the container.',
    'cron' => 'The container that comes with the program does this by itself. For one of your own, let the scheduler of the server start this every five minutes, with “docker exec” and the name of the container in front of it.',
    'base' => 'Add a container with MariaDB, and hand its address over in the variable DATABASE_URL: mysql://user:password@host/name',
    'certificate' => 'Start the network with DOMAIN=your.address docker compose --profile web up -d and it gets a certificate by itself. In front of a container of your own, a proxy such as Caddy or Traefik does that.',
];
