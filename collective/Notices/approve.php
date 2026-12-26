<?php
return ['title' => 'Something of mine has been approved', 'icon' => 'check', 'order' => 42, 'on' => 'approve', 'group' => 'Network', 'to' => static fn ($idea) => [$idea->person], 'text' => 'It has been published: {idea}'];
