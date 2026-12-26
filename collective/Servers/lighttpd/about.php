<?php
return ['title' => 'lighttpd', 'order' => 4.5, 'file' => '', 'fits' => static fn (string $software): bool => stripos($software, 'lighttpd') !== false,
    'how' => 'This web server does not read “.htaccess”. Put these lines into its configuration, and start it again.'];
