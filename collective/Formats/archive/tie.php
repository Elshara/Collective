<?php
namespace Collective;

/** Writes a connection between two ideas into the complete data. */
return function (Export $export, array $link): void {
    $export->add('collective.json', ",\n" . Format::json($link));
};
