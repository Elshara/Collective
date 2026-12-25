<?php
return ['title' => 'Something of mine has been approved', 'icon' => 'check', 'order' => 42, 'on' => 'approve', 'group' => 'Network', 'to' => static fn ($thing) => [$thing->person], 'text' => 'It has been published: {thing}'];
