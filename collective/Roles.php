<?php
namespace Collective;

/**
 * Who somebody is, in general (member, moderator) or for one idea (author, friend, insider). The function "fits" decides
 * whether somebody has the role for an idea. Roles without it are given to people.
 */
final class Roles extends Words {
    const MADE = 'role';
}
