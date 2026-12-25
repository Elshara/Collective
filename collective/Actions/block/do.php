<?php
namespace Collective;

/**
 * Blocks a person: neither sees the other, and neither follows the other any more. Doing it again takes it back.
 *
 *     Link::add(ben()->id, 'follows', ada()->id);
 *     Action::run('block', ben(), [], ada());
 *     [Link::exists(ada()->id, 'blocks', ben()->id), Link::exists(ben()->id, 'follows', ada()->id), ben()->sees(make('post', [], ada()))]  →  [true, false, false]
 *     Action::run('block', ben(), [], ada());
 *     Link::exists(ada()->id, 'blocks', ben()->id)  →  false
 */
return function (Thing $thing, array $values, Person $person): void {
    Action::toggle(Actions::get('block'), $thing, $values, $person);
    if (! Link::exists($person->id, 'blocks', $thing->id)) { return; }
    Link::remove($person->id, 'follows', $thing->id);
    Link::remove($thing->id, 'follows', $person->id);
    $thing->recount();
    $person->recount();
};
