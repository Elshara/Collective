<?php
namespace Collective;

/**
 * The network looks again as it did.
 *
 *     Actions::get('set_look')->undo(null, ['was' => '{"look":{"theme":"ink"}}'], cora());
 *     Look::of()['theme']  →  'ink'
 */
return function (?Idea $idea, array $row, Person $person): void {
    if (! $idea) { Setting::restore($row); }
};
