<?php
namespace Collective;

/** Shows how far a copy has come. See Work/progress.php */
return function (Export $export, bool $isWhole = false): Html {
    return $export->progress();
};
