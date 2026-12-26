<?php
namespace Collective;

/**
 * Only what has a blank can be filled in.
 *
 *     Action::fits(Actions::get('fill_in'), make('post', ['text' => '<p>I like ___.</p>'], ada()), ben())  →  true
 *     Action::fits(Actions::get('fill_in'), make('post', ['text' => '<p>I like it.</p>'], ada()), ben())  →  false
 */
return fn (Idea $idea, Person $person): bool => ! $idea->locked && Sentence::blanks($idea->text) !== [];
