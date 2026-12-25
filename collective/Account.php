<?php
namespace Collective;

/**
 * What somebody needs to sign in: a name, an e-mail address and a password. Everything else about people is in Person.
 */
final class Account extends Folder {

    /** Longer passwords are cut, because working out their hash would take long */
    const LONGEST_PASSWORD = 256;
}
