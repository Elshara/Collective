<?php
namespace Collective;

/** Whether the server is well, and how it sends e-mail. */
return fn (Menu $menu): array => [...$menu->pages('settings/server'), 'do:set_mail', 'do:test_mail'];
