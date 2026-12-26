<?php
namespace Collective;

/**
 * Only something with questions can be checked.
 *
 *     Action::fits(Actions::get('check'), make('lesson'), ben())  →  false
 */
return fn (Thing $thing, Person $person): bool => (bool) $thing->questions();
