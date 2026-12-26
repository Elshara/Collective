<?php
namespace Collective;

/**
 * Returns what the last complete checkup has found.
 *
 *     \Collective_Settings::setText('checkups', '{"closed":["good","Closed.","",[]]}');
 *     Checkup::last()  →  ['closed' => ['good', 'Closed.', '', []]]
 */
return function (): array {
    return (array) json_decode((string) \Collective_Settings::text('checkups'), true);
};
