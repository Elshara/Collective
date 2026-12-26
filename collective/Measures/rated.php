<?php
return ['title' => 'Best rated', 'icon' => 'star', 'order' => 9, 'needs' => 'ratings', 'sql' => 'COALESCE(t.rating, 0)'];
