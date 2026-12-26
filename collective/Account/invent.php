<?php
namespace Collective;

/**
 * Invents a password that nobody can guess, for those who have not chosen one.
 *
 *     [strlen(Account::invent()), Account::invent() === Account::invent()]  →  [19, false]
 */
return function (): string {
    return implode('-', str_split(bin2hex(random_bytes(8)), 4));
};
