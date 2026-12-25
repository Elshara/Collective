<?php
/**
 * Remembers results that take long to work out, for all requests.
 *
 * Entries may carry labels, so that everything that depends on, say, a topic can be removed at once.
 */
class XN_Cache {

    /** Pass to remove() to empty the cache. */
    const ALL = '*';
    const MAX_DATA_SIZE = 1000000;
    /** Nothing is kept longer than this many seconds. */
    const LIFETIME = 604800;

    /**
     * Returns what has been stored, or null.
     *
     * @param string|array $id  an ID, or an array of them to get an array of those found, keyed by ID
     * @param int|null $maxAge  ignore entries that are older than this many seconds
     */
    public static function get($id, $maxAge = null) {
        if (is_array($id)) {
            $found = array();
            foreach ($id as $one) { $data = self::get($one, $maxAge); if ($data !== null) { $found[$one] = $data; } }
            return $found;
        }
        $row = Collective_Db::row('SELECT data, created FROM {cache} WHERE id = ?', array(self::key($id)));
        if (! $row || $row['created'] < time() - ($maxAge === null ? self::LIFETIME : min((int) $maxAge, self::LIFETIME))) { return null; }
        $data = @unserialize($row['data']);
        return $data === false && $row['data'] !== 'b:0;' ? null : $data;
    }

    /** Stores data that can be serialized. @param string|array|null $labels */
    public static function put($id, $data, $labels = null) {
        $text = serialize($data);
        if (strlen($text) > self::MAX_DATA_SIZE) { self::remove($id); return false; }
        Collective_Db::upsert('cache', array('id' => self::key($id), 'data' => $text, 'created' => time()), array('id'));
        self::label($id, $labels);
        if (random_int(1, 500) === 1) { self::_clean(); }
        return true;
    }

    /** Stores data unless there is an entry already; returns whether it was stored. */
    public static function insert($id, $data, $labels = null) {
        Collective_Db::exec('DELETE FROM {cache} WHERE id = ? AND created < ?', array(self::key($id), time() - self::LIFETIME));
        if (! Collective_Db::insertIgnore('cache', array('id' => self::key($id), 'data' => serialize($data), 'created' => time()))) { return false; }
        self::label($id, $labels);
        return true;
    }

    /** Removes entries. @param string|array $ids  or ALL */
    public static function remove($ids = array()) {
        if ($ids === self::ALL) {
            Collective_Db::exec('DELETE FROM {cache}');
            Collective_Db::exec('DELETE FROM {cache_label}');
            return;
        }
        self::removeKeys(array_map(array(self::class, 'key'), array_values((array) $ids)));
    }

    public static function _remove($ids) {
        self::remove($ids);
    }

    /** Removes the entries that carry any of the labels. */
    public static function invalidate($labels) {
        $keys = array_map(array(self::class, 'key'), array_values((array) $labels));
        foreach (array_chunk($keys, 200) as $chunk) {
            $marks = Collective_Db::marks($chunk);
            self::removeKeys(Collective_Db::column("SELECT cache_id FROM {cache_label} WHERE label IN ($marks)", $chunk));
        }
    }

    private static function removeKeys(array $keys): void {
        foreach (array_chunk(array_values(array_unique($keys)), 200) as $chunk) {
            $marks = Collective_Db::marks($chunk);
            Collective_Db::exec("DELETE FROM {cache} WHERE id IN ($marks)", $chunk);
            Collective_Db::exec("DELETE FROM {cache_label} WHERE cache_id IN ($marks)", $chunk);
        }
    }

    private static function label($id, $labels): void {
        foreach (array_unique((array) $labels) as $label) { Collective_Db::insertIgnore('cache_label', array('label' => self::key($label), 'cache_id' => self::key($id))); }
    }

    /** @internal  Removes what has expired. */
    public static function _clean(): void {
        Collective_Db::exec('DELETE FROM {cache} WHERE created < ?', array(time() - self::LIFETIME));
        Collective_Db::exec('DELETE FROM {cache_label} WHERE NOT EXISTS (SELECT 1 FROM {cache} c WHERE c.id = {cache_label}.cache_id)');
    }

    /** IDs can be of any length, so store a hash. */
    private static function key($id): string {
        return hash('sha256', (string) $id);
    }
}
