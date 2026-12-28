<?php
namespace Collective;

/**
 * Buttons that people make. Each is an idea of the kind "action" which says, value by value, what happens when somebody presses it:
 * something opens, something can be added, something is done that the program can do; or the button does something of its own, and
 * then it is an action like all others, with permissions, history, a way back, a command and an address for programs.
 */
final class Button extends Folder {

    /** How many people have pressed what, as far as this request has asked: number of the idea => [name of the button => number]. See counts.php */
    public static array $counts = [];
}
