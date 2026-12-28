<?php
namespace Collective;

/**
 * Says below the title what happens: whatever is put into an album or on a page stays where it is; a post gets an album of its own.
 *
 *     Actions::get('attach')->tells(make('page', ['title' => 'Welcome'], olivia()))  →  'It stays where it is, and stands here as well'
 *     Actions::get('attach')->tells(make('post'))  →  'An album, a folder, a project or a collection that belongs to it'
 */
return static fn (?Idea $idea): string => t($idea && ($idea->word()->refers || $idea->word()->attaches) ? 'It stays where it is, and stands here as well' : (string) Actions::get('attach')->about);
