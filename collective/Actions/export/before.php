<?php
namespace Collective;

/** Chooses beforehand what a link says, such as /export?format=wordpress. */
return function (array $things, array $values): array {
    return array_filter(array_intersect_key($values, ['what' => 0, 'format' => 0]), 'is_string');
};
