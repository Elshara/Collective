<?php
return ['title' => 'For you', 'icon' => 'sparkles', 'order' => 15, 'inner' => true, 'about' => 'What you follow comes first, then what others like',
    'sql' => 't.score + CASE WHEN EXISTS (SELECT 1 FROM {link} f WHERE f.source = {me} AND f.relation IN (\'follows\', \'member\') AND f.target IN (t.person, t.place)) THEN 2.5 ELSE 0 END
        + CASE WHEN EXISTS (SELECT 1 FROM {thing_value} a JOIN {thing_value} b ON b.field = \'tags\' AND b.text = a.text WHERE a.thing = {me} AND a.field = \'tags\' AND b.thing = t.id) THEN 1.2 ELSE 0 END
        + CASE WHEN EXISTS (SELECT 1 FROM {thing_value} a JOIN {thing} g ON g.kind = \'tag\' AND g.name = a.text JOIN {link} f ON f.target = g.id AND f.relation = \'follows\' WHERE a.thing = t.id AND a.field = \'tags\' AND f.source = {me}) THEN 2 ELSE 0 END
        + CASE WHEN t.person = {me} THEN 1 ELSE 0 END'];
