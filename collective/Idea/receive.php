<?php
namespace Collective;

/**
 * Lets an idea know that something has been put into it: it is as lively as what is in it, and its kind may do more, see
 * Kinds/page/receives.php.
 *
 *     $album = make('album', ['active' => 5], ada()); $album->receive();
 *     $album->active > 5  →  true
 */
return function (Idea $holder): void {
    if ($holder->word()->can('receives')) { $holder->word()->receives($holder); }
    $holder->liven();
};
