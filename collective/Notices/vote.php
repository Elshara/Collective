<?php
return ['title' => 'Somebody votes in my poll', 'icon' => 'vote', 'order' => 7, 'on' => 'vote', 'push' => false, 'joins' => true,
    'to' => static fn ($thing) => [$thing->person], 'text' => '{actor} has voted: {thing}', 'many' => '{actor} and {others} have voted: {thing}'];
