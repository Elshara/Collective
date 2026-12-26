<?php
return ['title' => 'PHP’s own server', 'order' => 5, 'fits' => static fn (string $software): bool => PHP_SAPI === 'cli-server', 'how' => 'Start it with the file that knows the rules: php -S localhost:8000 index.php'];
