<?php
namespace Collective;

/**
 * Says what is asked when it has been decided what people are asked who join: as long as nothing can be added, the first format.
 *
 *     Person::current(olivia());
 *     foreach (['description', 'privacy', 'joining'] as $name) { Setting::set($name, 'everyone'); }
 *     Action::run('shape', null, ['kind' => 'person', 'parts' => []], olivia());
 *     Actions::get('shape')->then()  →  null
 *     Kind::blank();
 *     Actions::get('shape')->then()->given  →  []
 */
return function (): ?Wizard {
    return Network::next();
};
