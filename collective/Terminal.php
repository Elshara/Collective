<?php
namespace Collective;

/** The network in a terminal: "php collective.php", and the questions of the installation. */
final class Terminal extends Folder {

    /** What was made, changed or shown last: the numbers of these ideas. "it" means them in a conversation */
    public static array $it = [];

    /** What stands before every command outside of a conversation */
    public static string $before = 'php collective.php ';
}
