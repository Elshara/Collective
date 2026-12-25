<?php
return ['title' => 'Somebody hands something over to me', 'icon' => 'user-round-check', 'order' => 11, 'on' => 'give', 'mail' => 'now', 'to' => static fn ($thing) => [$thing->person], 'text' => '{actor} has handed over to you: {thing}'];
