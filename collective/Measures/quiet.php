<?php
return ['title' => 'Without an answer', 'icon' => 'ear', 'order' => 12, 'sql' => 'CASE WHEN t.replies = 0 THEN t.published ELSE 0 END', 'about' => 'New things that nobody has answered yet'];
