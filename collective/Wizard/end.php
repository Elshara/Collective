<?php
namespace Collective;

/**
 * Forgets what has been answered: it is done, or somebody does not want it any more.
 *
 *     $wizard = Wizard::of(Actions::get('report'))->keep();
 *     $wizard->end();
 *     Wizard::kept($wizard->code)  →  null
 */
return function (Wizard $wizard): void {
    if ($wizard->code !== '') { Db::exec('DELETE FROM {pass} WHERE code = ? AND type = \'walk\'', [$wizard->code]); }
};
