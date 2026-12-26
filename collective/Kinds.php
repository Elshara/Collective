<?php
namespace Collective;

/**
 * Kinds of ideas: post, photo, event, person, space ... A kind says which fields its ideas have, how they are shown and
 * who may do what with them by default. People can design their own kinds on the screen; they look exactly the same.
 */
final class Kinds extends Words {
    const MADE = 'kind';
}
