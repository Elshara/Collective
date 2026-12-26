<?php
return ['title' => 'Web host', 'order' => 90, 'fits' => static fn (): bool => true,
    'version' => 'In the panel of your host, choose PHP {version}.',
    'part' => 'In the panel of your host, switch on “{name}”, usually on the page on which the version of PHP is chosen. If it is not there, ask your host.',
    'limit' => 'In the panel of your host, set “{name}” to {value}, on the page with the settings of PHP.',
    'cron' => 'In the panel of your host, open “Cron Jobs” and add one that runs every five minutes.',
    'base' => 'In the panel of your host, create a database and a user who may do everything with it.',
    'certificate' => 'Most hosts have free certificates. In the panel of your host, look for “SSL”.',
    'address' => 'In the panel of your host, create the subdomain {address}. As its folder, enter {folder}',
];
