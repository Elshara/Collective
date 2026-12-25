<?php
return ['title' => 'Something of mine has been hidden', 'icon' => 'eye-off', 'order' => 41, 'on' => 'hide', 'group' => 'Network', 'mail' => 'now', 'required' => true, 'why' => true, 'to' => static fn ($thing) => [$thing->person], 'text' => 'A moderator has hidden {thing}'];
