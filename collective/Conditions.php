<?php
namespace Collective;

/**
 * Comparisons: "is", "contains", "before" ... Each has the facts
 *
 *     takes   what it needs to know: value, values, number, two, days, or nothing
 *     sql     how the database asks for it: {has} is what the field contains, {wants} the value; or
 *     not     the comparison of which it is the opposite
 *     suits   types of values for which it is offered: text, number, time, list, yes
 *
 * and the function fits($has, $wants), which decides the same in the program.
 */
final class Conditions extends Words { }
