<?php
namespace Collective;

/**
 * Returns the kinds of databases that PHP can talk to here.
 *
 *     in_array('sqlite', Database::drivers(), true)  →  true
 */
return function (): array {
    return class_exists('PDO') ? \PDO::getAvailableDrivers() : [];
};
