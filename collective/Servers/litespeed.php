<?php
return ['title' => 'LiteSpeed', 'like' => 'apache', 'order' => 2, 'fits' => static fn (string $software): bool => stripos($software, 'litespeed') !== false,
    'how' => 'The rules belong into the file “.htaccess”, but the server does not follow them. The free LiteSpeed reads that file only when it starts, and only if “Auto Load from .htaccess” is switched on for this website. Switch it on, and restart the server.'];
