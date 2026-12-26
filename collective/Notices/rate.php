<?php
return ['title' => 'Somebody rates something of mine', 'icon' => 'star', 'order' => 6, 'on' => 'rate', 'joins' => true,
    'to' => static fn ($idea) => [$idea->person], 'text' => '{actor} has rated {idea}', 'many' => '{actor} and {others} have rated {idea}'];
