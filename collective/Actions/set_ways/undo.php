<?php
namespace Collective;

/**
 * The menu is again as it was.
 *
 *     Actions::get('set_ways')->undo(null, ['was' => '{"ways":[{"title":"A","address":"/a"}]}'], cora());
 *     Page::ways()[0][0]  →  '/a'
 */
return function (?Thing $thing, array $row, Person $person): void {
    Setting::restore($row);
};
