<?php
namespace Collective;

/**
 * Checks for uploaded files. Each gets the path of the file, its name, the person who sends it and the report so far. It
 * returns nothing if all is well, or an array: "problem" refuses the file and tells the person why, "state" => "waiting"
 * lets a moderator decide, "note" is for the report, "path" is a cleaned copy to use instead.
 */
final class Checks extends Words { }
