<?php
namespace Collective;

/**
 * Notes that something did not work, and why. The first hundred notes are kept.
 *
 *     $import = Thing::make('import', [], ada());
 *     $import->remark('a.jpg', 'Damaged');
 *     [$import->remarks, $import->troubles]  →  [[['what' => 'a.jpg', 'why' => 'Damaged']], 1]
 */
return function (Work $work, string $what, string $why): void {
    $remarks = (array) $work->remarks;
    $remark = ['what' => mb_substr($what, 0, 150), 'why' => mb_substr($why, 0, 300)];
    if (in_array($remark, $remarks, true)) { return; } // tried a second time
    if (count($remarks) < 100) { $remarks[] = $remark; $work->remarks = $remarks; }
    $work->troubles = (int) $work->troubles + 1;
};
