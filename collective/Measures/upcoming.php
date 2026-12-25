<?php
return ['title' => 'Coming up', 'icon' => 'calendar-clock', 'order' => 11, 'down' => false, 'about' => 'What happens next comes first; what is over comes last',
    'join' => 'LEFT JOIN {thing_value} sb ON sb.thing = t.id AND sb.field = \'time\' AND sb.position = 0 LEFT JOIN {thing_value} se ON se.thing = t.id AND se.field = \'time\' AND se.position = 1',
    'sql' => 'CASE WHEN COALESCE(se.number, sb.number) >= {now} THEN 0 WHEN sb.number IS NULL THEN 2 ELSE 1 END, ABS(COALESCE(sb.number, 0) - {now})'];
