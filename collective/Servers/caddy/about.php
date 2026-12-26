<?php
return ['title' => 'Caddy', 'order' => 4, 'file' => '', 'fits' => static fn (string $software): bool => stripos($software, 'caddy') !== false,
    'how' => 'This web server does not read “.htaccess”. Put these lines into the part for this address in your “Caddyfile”, and load it again.'];
