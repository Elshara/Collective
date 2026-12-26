<?php
namespace Collective;

/**
 * Something that takes longer than a page may take: an import, a copy to take along. It is a thing of its own, so that
 * people can see how far it is, pause it, go on, and find it again. Each word in PASSES is a function that gets the moment
 * at which it has to stop, and returns whether it is through; it remembers by itself where it has stopped. The page that
 * is open does the work slice by slice (Scripts/carry.js), and without the page the jobs of the network (Jobs/work.php).
 *
 *     stage            ready, running, paused, finished, failed, undone
 *     pass, at         what is being done, and where it goes on
 *     done, total      for showing how far it is
 *     every, next      how often it is done anew, and when
 *     remarks          what did not work
 */
abstract class Work extends Thing {

    /** What is done one after the other */
    const PASSES = [];

    /** Whether the person looks at the page while the work is done, and so sees by themselves that it is finished */
    public bool $isWatched = false;
}
