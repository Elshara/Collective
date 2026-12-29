<?php
namespace Collective;

/**
 * Returns the keys of entries that have some: what an entry does => key. They work on every page, as long as nobody writes.
 *
 *     Menu::keys()['page:add']  →  'N'
 */
return fn (): array => ['page:add' => 'N', 'deed:edit' => 'E', 'do:undo?step=last' => 'Z', 'page:home' => 'H', 'page:search' => 'S', 'run:find' => 'Alt+/', 'run:keys' => '?', 'run:print' => 'P'];
