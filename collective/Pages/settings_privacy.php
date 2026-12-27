<?php
namespace Collective;

return ['title' => 'How others can interact with me', 'about' => 'Who sees my page, who may write, answer, share, invite', 'icon' => 'hand', 'who' => ['member'], 'part' => 'settings', 'level' => 'person', 'group' => 'People', 'order' => 20,
    'show' => static fn (Page $page): Html => Page::choices($page, 'privacy')];
