<?php
namespace Collective;

/**
 * Keeps something about a key.
 *
 *     $pass = Pass::opened(Pass::make(ada(), 'Phone', ['can' => 'all'])); $pass->note(['shown' => true]);
 *     [Pass::of(ada())[0]->isShown, Pass::of(ada())[0]->can]  →  [true, 'all']
 */
return function (Pass $pass, array $more): void {
    $data = (array) json_decode((string) Db::value('SELECT data FROM {pass} WHERE id = ?', [$pass->id]), true);
    Db::update('pass', ['data' => json_encode($more + $data)], ['id' => $pass->id]);
};
