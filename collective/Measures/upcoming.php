<?php
return ['title' => 'Coming up', 'icon' => 'calendar-clock', 'order' => 11, 'needs' => 'time', 'down' => false, 'about' => 'What happens next comes first; what is over comes last',
    'join' => 'LEFT JOIN {idea_value} sb ON sb.idea = t.id AND sb.field = \'time\' AND sb.position = 0 LEFT JOIN {idea_value} se ON se.idea = t.id AND se.field = \'time\' AND se.position = 1',
    'sql' => 'CASE WHEN COALESCE(se.number, sb.number) >= {now} THEN 0 WHEN sb.number IS NULL THEN 2 ELSE 1 END, ABS(COALESCE(sb.number, 0) - {now})'];
