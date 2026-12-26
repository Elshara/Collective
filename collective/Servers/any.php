<?php
return ['title' => 'Web server', 'order' => 90, 'file' => '', 'fits' => static fn (string $software): bool => true, 'how' => 'Every request that is not for a public file has to lead to “index.php”. The rules for some web servers are in docs/DEPLOY.md.'];
