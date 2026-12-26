<?php
return ['title' => 'Somebody hands something over to me', 'icon' => 'user-round-check', 'order' => 11, 'on' => 'give', 'mail' => 'now', 'to' => static fn ($idea) => [$idea->person], 'text' => '{actor} has handed over to you: {idea}'];
