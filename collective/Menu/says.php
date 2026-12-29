<?php
namespace Collective;

/**
 * Returns the title of an entry as it stands in a menu: with dots behind it if something is asked before anything happens, as everybody knows it from programs.
 *
 *     Menu::says(['title' => 'Print'])  →  'Print'
 *     Menu::says(['title' => 'New format', 'asks' => true])  →  "New format\u{A0}…"
 *     Menu::says(['title' => 'What is it called?', 'asks' => true])  →  'What is it called?'
 */
return fn (array $entry): string => $entry['title'] . (empty($entry['asks']) || preg_match('/[…?]$/uD', $entry['title']) ? '' : "\u{A0}…");
