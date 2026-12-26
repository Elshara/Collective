<?php
namespace Collective;

/**
 * Returns how large the data is, in bytes.
 *
 *     Database::size() > 1000  →  true
 */
return function (): int {
    if (Db::isMysql()) { return (int) Db::value('SELECT SUM(data_length + index_length) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name LIKE ? ESCAPE ?', [Db::like(Config::get('db.prefix', '')) . '%', '!']); }
    return (int) Db::value('PRAGMA page_count') * (int) Db::value('PRAGMA page_size');
};
