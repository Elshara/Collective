<?php
return ['title' => 'nginx', 'order' => 3, 'file' => '', 'fits' => static fn (string $software): bool => stripos($software, 'nginx') !== false,
    'how' => 'This web server does not read “.htaccess”. Put these lines into the “server” part of its configuration, or into the field for nginx rules in the panel of your host, and load it again.'];
