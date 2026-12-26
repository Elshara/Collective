<?php
return ['title' => 'DirectAdmin', 'order' => 4, 'fits' => static fn (): bool => @is_dir('/usr/local/directadmin'),
    'version' => 'In DirectAdmin, open “Select PHP version”, and choose PHP {version}.',
    'part' => 'In DirectAdmin, open “Select PHP version”, then “Extensions”, and tick “{name}”. If there is no such page, ask your host to switch it on.',
    'limit' => 'In DirectAdmin, open “Select PHP version”, then “Options”, and set “{name}” to {value}.',
    'cron' => 'In DirectAdmin, open “Cron Jobs” and add one that runs every five minutes: enter */5 as the minute, and * everywhere else.',
    'base' => 'In DirectAdmin, open “MySQL Management” and create a database. The user is created on the same page.',
    'certificate' => 'In DirectAdmin, open “SSL Certificates”, and choose the free one from Let’s Encrypt.',
    'address' => 'In DirectAdmin, open “Subdomain Management” and create {address}. Its folder has to be {folder}',
];
