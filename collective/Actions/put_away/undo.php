<?php
namespace Collective;

/**
 * The guide appears again.
 *
 *     ada()->keep('away', ['start']); Actions::get('put_away')->undo(null, ['was' => '{"away":[]}'], ada());
 *     ada()->refresh()->away  →  null
 */
return function (?Idea $idea, array $row, Person $person): void {
    $person->keep('away', $row['was']['away'] ?? []);
};
