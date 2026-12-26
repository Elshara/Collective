<?php
return ['title' => 'Feeds and archives', 'icon' => 'package-open', 'group' => 'host', 'order' => 4, 'before' => true, 'parts' => ['dom', 'libxml', 'SimpleXML', 'xmlreader', 'zlib'],
    'gives' => 'Feeds, calendars, tables and packed archives can be read and written.', 'without' => 'Feeds, calendars, tables and packed archives cannot be read or written yet, so nothing can be taken over from other networks.'];
