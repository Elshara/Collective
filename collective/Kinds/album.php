<?php
return ['title' => 'Album', 'plural' => 'Albums', 'heard' => static fn (array $signs): float => $signs['isName'] ? .45 : 0, 'like' => 'folder', 'also' => ['gallery'], 'about' => 'Photos, videos or songs that belong together', 'icon' => 'images', 'address' => 'albums', 'order' => 4, 'holds' => ['photo', 'video', 'song'],
    'shows' => ['attached' => [], '*' => ['display' => 'gallery']]];
