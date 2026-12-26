<?php
namespace Collective;

/**
 * Notes that something could not be taken over, and why. The first hundred notes are kept.
 *
 *     $import = Thing::make('import', [], ada());
 *     $import->remark('a.jpg', 'Damaged');
 *     [$import->remarks, $import->troubles]  →  [[['what' => 'a.jpg', 'why' => 'Damaged']], 1]
 */
return function (Import $import, string $what, string $why): void {
    $remarks = (array) $import->remarks;
    if (count($remarks) < 100) { $remarks[] = ['what' => mb_substr($what, 0, 150), 'why' => mb_substr($why, 0, 300)]; $import->remarks = $remarks; }
    $import->troubles = (int) $import->troubles + 1;
};
