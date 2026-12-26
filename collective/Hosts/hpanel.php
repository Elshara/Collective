<?php
return ['title' => 'hPanel', 'about' => 'the panel of Hostinger', 'order' => 1, 'fits' => static fn (): bool => (bool) preg_match('@^/home/u\d+/domains/@', NF_APP_BASE),
    'version' => 'In hPanel, open the dashboard of the website, then “PHP Configuration”, and choose PHP {version}.',
    'part' => 'In hPanel, open the dashboard of the website, then “PHP Configuration”, “PHP extensions”, and tick “{name}”.',
    'limit' => 'In hPanel, open the dashboard of the website, then “PHP Configuration”, “PHP options”, and set “{name}” to {value}.',
    'cron' => 'In hPanel, open the dashboard of the website, then “Cron Jobs”, and add one that runs every five minutes.',
    'base' => 'In hPanel, open the dashboard of the website, then “Databases”, and create a database with its user.',
    'certificate' => 'In hPanel, open the dashboard of the website, then “SSL”, and install the free one.',
    'address' => 'In hPanel, open the dashboard of the website, then “Subdomains”, and create {address}. As its folder, enter {folder}',
];
