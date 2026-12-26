<?php
namespace Collective;

/** Writes a connection between two things that are in the file. */
return function (Export $export, array $link): void {
    $export->add('', ",\n" . Format::json($link));
};
