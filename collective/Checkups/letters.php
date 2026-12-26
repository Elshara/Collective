<?php
return ['title' => 'Letters', 'icon' => 'languages', 'group' => 'host', 'order' => 2, 'before' => true, 'isNeeded' => true, 'parts' => ['mbstring', 'ctype', 'filter'],
    'gives' => 'Names and texts in every language work.', 'without' => 'The network cannot run without this, because it could not read names and texts in all languages.'];
