<?php
// What has been moved by hand has a number of its own, for what an idea only points to at the connection. The rest comes by its date
return ['title' => 'My own order', 'icon' => 'list-ordered', 'order' => 13, 'down' => false, 'about' => 'The order that somebody has made by hand',
    'join' => 'LEFT JOIN {idea_value} sp ON sp.idea = t.id AND sp.field = \'position\' AND sp.position = 0 LEFT JOIN {link} sh ON sh.source = {in} AND sh.relation = \'holds\' AND sh.target = t.id',
    'sql' => 'CASE WHEN sh.id IS NULL THEN COALESCE(sp.number, t.created) ELSE COALESCE(sh.number, sh.created) END, t.id'];
