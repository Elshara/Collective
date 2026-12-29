<?php
namespace Collective;

/**
 * Names the place of an entry on the page of its menu, so that a link can lead to that very entry, also without scripts.
 *
 *     Menu::anchor('deed:cowrite')  →  'at-deed-cowrite'
 *     Menu::anchor('do:edit?about=18&step=title')  →  'at-do-edit-about-18-step-title'
 *     Menu::anchor('')  →  ''
 */
return fn (string $key): string => $key === '' ? '' : 'at-' . trim((string) preg_replace('/[^a-z0-9_]+/i', '-', $key), '-');
