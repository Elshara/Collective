<?php
namespace Collective;

/**
 * What people are told about. "on" names the actions after which it happens, the function to($thing, $person, $values)
 * returns the numbers of the people who are told, and "text" says what they read. With "joins", several of the same sort
 * become one: "Ada and three others like your photo".
 */
final class Notices extends Words { }
