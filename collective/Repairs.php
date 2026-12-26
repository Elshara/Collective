<?php
namespace Collective;

/**
 * What the owner of a network can put right without getting into it: after moving to another address, when nobody can sign
 * in any more, or when the host has changed the database. Whoever can open the files of a website is its owner, so the
 * page install.php asks for a code from one of them. In a terminal, nothing has to be proved: "php install.php repair".
 *
 * Facts: title, about, button, order, fields, option (its name in the terminal if it has no fields), fits(address) whether
 * it is offered, do(values, address) does it and says what has been done.
 */
final class Repairs extends Words { }
