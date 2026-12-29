<?php
namespace Collective;

/**
 * Says whether a toolbar counts for others as well, and not only for whoever has put it together: that is up to those who look after the network. It is asked each
 * time, so a toolbar goes together with the role of its author.
 *
 *     $of = static fn (Person $person) => make('toolbar', ['stands' => 'top', 'entries' => [['what' => 'page:search']]], $person);
 *     [Toolbar::isForAll($of(olivia())), Toolbar::isForAll($of(ada()))]  →  [true, false]
 */
return function (Idea $toolbar): bool {
    $author = Idea::get($toolbar->person);
    return $author instanceof Person && $author->may('shape_network');
};
