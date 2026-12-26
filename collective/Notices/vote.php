<?php
return ['title' => 'Somebody votes in my poll', 'icon' => 'vote', 'order' => 7, 'on' => 'vote', 'push' => false, 'joins' => true,
    'to' => static fn ($idea) => [$idea->person], 'text' => '{actor} has voted: {idea}', 'many' => '{actor} and {others} have voted: {idea}'];
