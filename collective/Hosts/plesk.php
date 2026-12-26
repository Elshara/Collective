<?php
return ['title' => 'Plesk', 'order' => 3, 'fits' => static fn (): bool => str_contains(PHP_BINDIR, '/opt/plesk/') || @is_dir('/usr/local/psa'),
    'version' => 'In Plesk, open “PHP Settings” of the website, and choose PHP {version}.',
    'part' => 'In Plesk, whoever runs the server switches on “{name}”, under “Tools & Settings”, “PHP Settings”. If you do not see that page, ask your host.',
    'limit' => 'In Plesk, open “PHP Settings” of the website, and set “{name}” to {value}.',
    'cron' => 'In Plesk, open “Scheduled Tasks” of the website and add a task that runs every five minutes: “Cron style”, */5 * * * *',
    'base' => 'In Plesk, open “Databases” of the website and choose “Add Database”. The user is created on the same page.',
    'certificate' => 'In Plesk, open “SSL/TLS Certificates” of the website, and install the free one from Let’s Encrypt.',
    'address' => 'In Plesk, choose “Add Subdomain” and enter {address}. As its document root, enter {folder}',
];
