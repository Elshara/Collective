<?php
return ['title' => 'Apache', 'order' => 1, 'file' => '.htaccess', 'fits' => static fn (string $software): bool => stripos($software, 'apache') !== false,
    'how' => 'The rules belong into the file “.htaccess”, but the server does not follow them, or refuses them. Ask your host to switch on “mod_rewrite” and to allow the file (“AllowOverride All”).'];
