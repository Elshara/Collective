<?php
namespace Collective;

/**
 * Returns the kind of place where the data of this network is kept.
 *
 *     Database::here()->name  →  Db::isMysql() ? 'mysql' : 'file'
 */
return function (): Word {
    return Databases::get(Db::isMysql() ? 'mysql' : 'file');
};
