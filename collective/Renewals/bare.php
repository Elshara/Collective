<?php
namespace Collective;

/** Only what somebody has built: spaces are a format like others now, and ready-made formats go back to the shelf as well if nobody but the owner can see anything of them. It stands in the history of the owner, and can be taken back. */
return ['title' => 'Only what you have built', 'order' => 2, 'do' => static function (Person $owner): void {
    Action::run('empty_shelf', null, ['mine' => '1'], $owner, 'update');
}];
