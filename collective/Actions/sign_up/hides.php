<?php
namespace Collective;

/**
 * Returns what a form for joining carries unseen, so that programs which fill in everything are noticed; see Trap/fields.php.
 *
 *     str_contains(Reader::find('Actions/sign_up', 'hides')(), 'name="sent_at"')  →  true
 */
return static fn (): Html => Trap::fields();
