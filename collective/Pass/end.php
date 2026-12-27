<?php
namespace Collective;

/**
 * Takes a key back: from now on, nobody can use it. Its name stays for the history.
 *
 *     $pass = Pass::opened(Pass::make(ada(), 'Old phone')); $pass->end();
 *     [$pass->works(), Pass::of(ada())[0]->works()]  →  [false, false]
 */
return function (Pass $pass): void {
    $pass->isTaken = true;
    $pass->note(['taken' => true]);
};
