<?php
return ['title' => 'My role changes', 'icon' => 'shield', 'order' => 40, 'on' => 'role', 'group' => 'Network', 'mail' => 'now', 'required' => true, 'to' => static fn ($thing) => [$thing->id], 'text' => '{actor} has changed your role'];
