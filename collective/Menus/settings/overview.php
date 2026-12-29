<?php
namespace Collective;

/** The network at a glance, everything that has been posted, and all settings on one page. */
return fn (Menu $menu): array => $menu->pages('settings/overview');
