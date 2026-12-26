<?php
return ['title' => 'What ends first', 'icon' => 'hourglass', 'order' => 12, 'needs' => 'ends', 'down' => false, 'about' => 'The nearest date comes first; what has no date comes last',
    'sql' => 'CASE WHEN t.ends > 0 THEN 0 ELSE 1 END, t.ends'];
