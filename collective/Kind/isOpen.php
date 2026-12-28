<?php
namespace Collective;

/**
 * Returns whether somebody without an account can open the list of a format: in a network that is open to everyone, or if there is
 * something in it that everyone can see, or if they may add the first one.
 *
 *     Setting::set('privacy', 'chosen');
 *     make('photo', ['audience' => 'members'], ada());
 *     Kind::isOpen(Kinds::get('photo'))  →  false
 *     welcomes('photo', 'publish');
 *     Kind::isOpen(Kinds::get('photo'))  →  true
 *     welcomes('photo'); make('photo', ['audience' => 'everyone'], ada());
 *     Kind::isOpen(Kinds::get('photo'))  →  true
 */
return function (Word $kind): bool {
    if (Network::isClosed() || $kind->isPiece) { return false; }
    $guest = Person::guest();
    return Setting::get('privacy') === 'everyone' || Action::begins(Actions::get('publish'), $kind->name, $guest) || Find::kind($kind->name, [], $guest)->ids(1);
};
