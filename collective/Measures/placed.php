<?php
return ['title' => 'My own order', 'icon' => 'list-ordered', 'order' => 13, 'down' => false, 'about' => 'The order that somebody has made by hand',
    'join' => 'LEFT JOIN {idea_value} sp ON sp.idea = t.id AND sp.field = \'position\' AND sp.position = 0', 'sql' => 'COALESCE(sp.number, 1000000), t.id'];
