<?php
namespace Collective;

return ['title' => 'Settings', 'about' => 'Every value that can be set, with how it is now: your own, and those of the network', 'icon' => 'settings', 'order' => 80, 'doors' => [
    'you' => ['You', 'user', 'who you are here, and how you like to read'],
    'mine' => ['My settings', 'sliders'],
    'network' => ['The network', 'home', 'what it is called, who can see it, who can join'],
    'all' => ['All values', 'list', 'one by one, with how each is now'],
    'mail' => ['E-mail', 'mail'],
    'page' => static fn (string $page): ?array => isset(Setting::pages()[$page]) ? [(string) Setting::pages()[$page], 'list'] : null,
]];
