<?php
namespace Collective;

return ['title' => 'Notices', 'about' => 'What I hear about: here, on the phone, by e-mail', 'icon' => 'bell', 'who' => ['member'], 'part' => 'settings', 'group' => 'People', 'order' => 21,
    'show' => static fn (Page $page): Html => Page::choices($page, 'notices')];
