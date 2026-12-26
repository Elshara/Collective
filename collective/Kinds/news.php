<?php
return ['title' => 'Announcement', 'plural' => 'Announcements', 'also' => ['notice', 'press release'], 'about' => 'News for everyone, shown at the top until people have read it', 'icon' => 'megaphone', 'address' => 'announcements', 'order' => 25, 'schema' => 'SpecialAnnouncement', 'who' => ['publish' => ['administrator', 'host']],
    'fields' => ['title' => ['required' => true], 'ends' => ['type' => 'moment', 'title' => 'Show until', 'column' => true, 'order' => 30], 'mail' => ['type' => 'yes', 'title' => 'Send it by e-mail as well', 'show' => 'none', 'order' => 31]]];
