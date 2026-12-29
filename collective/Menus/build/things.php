<?php
namespace Collective;

/** What can be done with one kind of building block: pages, lists, buttons, toolbars and whatever comes later. */
return fn (Menu $menu, string $name): array => $menu->things($name);
