<?php
namespace Collective;

/**
 * Returns the single keys that do something with what is on the page (see Scripts/shortcuts.js), so no function of the menus can have them.
 *
 *     in_array('J', Menu::taken(), true)  →  true
 */
return fn (): array => ['J', 'K', 'L', 'M'];
