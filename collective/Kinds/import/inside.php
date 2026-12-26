<?php
namespace Collective;

/** Shows how far an import has come. See Work/progress.php */
return function (Import $import, bool $isWhole = false): Html {
    return $import->progress();
};
