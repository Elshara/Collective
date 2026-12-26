<?php
namespace Collective;

/**
 * The guide appears again.
 *
 *     ada()->keep('away', ['start']); Actions::get('put_away')->undo(null, ['was' => '{"away":[]}'], ada());
 *     ada()->refresh()->away  →  null
 */
return function (?Idea $idea, array $row, Person $person): void {
    $person->keep('away', ((array) json_decode((string) $row['was'], true))['away'] ?? []);
};
