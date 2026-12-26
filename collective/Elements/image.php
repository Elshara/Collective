<?php
return ['title' => 'Picture', 'group' => 'old', 'becomes' => 'img', 'isEmpty' => true, 'needs' => 'src', 'has' => ['src', 'alt'], 'example' => '<image src="/r.png" alt="A rose">', 'gives' => '<img src="/r.png" alt="A rose" loading="lazy" decoding="async">'];
