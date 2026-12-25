<?php
return ['title' => 'Listener', 'order' => 50, 'hears' => static fn (string $action): bool => false];
