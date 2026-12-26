<?php
return ['title' => 'Docker', 'order' => 5, 'names' => ['dom' => '', 'xmlreader' => '', 'simplexml' => '', 'openssl' => '', 'pdo_sqlite' => ''], 'fits' => static fn (): bool => @is_file('/.dockerenv'),
    'version' => 'Build the container from an image with PHP {version}, such as php:{version}-apache.',
    'part' => 'Add this line to your Dockerfile and build the container again: RUN docker-php-ext-install {name}',
    'limit' => 'Set “{name}” to {value} in a file in /usr/local/etc/php/conf.d/ of the container.',
    'cron' => 'Let the scheduler of your server start this every five minutes, with “docker exec” and the name of the container in front of it.',
    'base' => 'Add a container with MariaDB, and hand its address over in the variable DATABASE_URL: mysql://user:password@host/name',
    'certificate' => 'Put a proxy with a certificate in front of the container, for example Caddy or Traefik. Both get certificates by themselves.',
];
