<?php
return ['title' => 'Somebody rates something of mine', 'icon' => 'star', 'order' => 6, 'on' => 'rate', 'joins' => true,
    'to' => static fn ($thing) => [$thing->person], 'text' => '{actor} has rated {thing}', 'many' => '{actor} and {others} have rated {thing}'];
