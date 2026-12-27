<?php
namespace Collective;

/** Who did what and when, how ideas were before, and how to get back there. */
final class History extends Folder {

    /** So many seconds long, people can take back what they have done, even if they could not do it any more */
    const SOON = 600;

    /** While many steps are taken back at once: the name that they share, see undoAll.php. Everything that is written meanwhile gets it as "_of" */
    public static string $together = '';
}
