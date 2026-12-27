<?php
/**
 * Access to the database: MySQL or MariaDB on a web host, SQLite for tests and for very small networks.
 *
 * Table names are written in braces, as in SELECT * FROM {content}; the installation's prefix replaces
 * them, so that several applications can share the single database that some hosting plans allow.
 */
final class Collective_Db {

    /** @var PDO|null */
    private static $pdo = null;
    private static $driver = '';
    private static $prefix = '';
    private static $depth = 0;
    /** @var array  files that stand for locks, by name, with how often this request holds them */
    private static $locks = array();

    /** Number of statements sent during this request, for diagnostics. */
    public static $count = 0;

    public static function pdo(): PDO {
        if (self::$pdo === null) {
            self::connect(Collective_Config::get('db', array()));
        }
        return self::$pdo;
    }

    /**
     * Opens the connection.
     *
     * @param array $settings  dsn, user, password, prefix
     * @throws PDOException  if the server refuses it
     */
    public static function connect(array $settings): void {
        if (empty($settings['dsn'])) { throw new Exception('No database has been set up; run install.php'); }
        self::$driver = strstr($settings['dsn'], ':', true);
        // A file is named without its folder, so that the network can move to another place on the disk
        if (preg_match('@^sqlite:([\w.-]+)$@', $settings['dsn'], $match)) { $settings['dsn'] = 'sqlite:' . Collective_Config::privatePath($match[1]); }
        self::$prefix = $settings['prefix'] ?? '';
        $options = array(
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => 10);
        if (self::$driver === 'mysql') {
            // Emulation saves a round trip per statement, and shared servers limit how many prepared statements may exist
            $options[PDO::ATTR_EMULATE_PREPARES] = true;
            // Count the rows an UPDATE matches, as SQLite does, not only those whose values differ
            $options[constant(PHP_VERSION_ID >= 80400 ? 'Pdo\\Mysql::ATTR_FOUND_ROWS' : 'PDO::MYSQL_ATTR_FOUND_ROWS')] = true;
        }
        self::$pdo = new PDO($settings['dsn'], $settings['user'] ?? null, $settings['password'] ?? null, $options);
        self::$depth = 0;
        if (self::$driver === 'mysql') {
            // Hosts differ in their defaults; state them, so that every installation behaves alike
            self::$pdo->exec("SET NAMES utf8mb4, time_zone = '+00:00', sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");
        } else {
            self::$pdo->exec('PRAGMA busy_timeout = 10000');
            self::$pdo->exec('PRAGMA journal_mode = WAL');
            self::$pdo->exec('PRAGMA synchronous = NORMAL');
            self::$pdo->sqliteCreateFunction('REGEXP_COUNT_WORDS', static fn ($text) => count(preg_split('/\s+/u', trim((string) $text))));
        }
    }

    public static function disconnect(): void {
        self::$pdo = null;
        self::$depth = 0;
    }

    /** Whether there is a connection already; without one, an error has to do with the way to the data. */
    public static function isConnected(): bool {
        return self::$pdo !== null;
    }

    /** Does something with another database, and goes back to the present one afterwards. */
    public static function with(array $settings, callable $do) {
        $before = array(self::$pdo, self::$driver, self::$prefix, self::$depth);
        try {
            self::connect($settings);
            return $do();
        } finally {
            list(self::$pdo, self::$driver, self::$prefix, self::$depth) = $before;
        }
    }

    public static function driver(): string {
        self::pdo();
        return self::$driver;
    }

    public static function isMysql(): bool {
        return self::driver() === 'mysql';
    }

    /** Replaces {name} by the real table name. */
    public static function expand(string $sql): string {
        return preg_replace('/\{(\w+)\}/', self::$prefix . '$1', $sql);
    }

    /**
     * Runs a statement.
     *
     * @param array $parameters  values for the ? placeholders; integers, booleans and null keep their type
     */
    public static function query(string $sql, array $parameters = array()): PDOStatement {
        $pdo = self::pdo();
        $sql = self::expand($sql);
        for ($attempt = 1; ; $attempt++) {
            try {
                self::$count++;
                $statement = $pdo->prepare($sql);
                foreach (array_values($parameters) as $i => $value) {
                    $type = PDO::PARAM_STR;
                    if (is_int($value)) { $type = PDO::PARAM_INT; }
                    elseif (is_bool($value)) { $type = PDO::PARAM_INT; $value = (int) $value; }
                    elseif ($value === null) { $type = PDO::PARAM_NULL; }
                    elseif (is_float($value)) { $value = rtrim(rtrim(sprintf('%.10F', $value), '0'), '.'); }
                    $statement->bindValue($i + 1, $value, $type);
                }
                $statement->execute();
                return $statement;
            } catch (PDOException $e) {
                $code = $e->errorInfo[1] ?? 0;
                // 1213 deadlock, 1205 lock wait timeout: the statement can simply be repeated, unless a transaction depends on earlier ones
                if ($attempt < 4 && self::$depth === 0 && self::$driver === 'mysql' && ($code == 1213 || $code == 1205)) {
                    usleep(random_int(20000, 80000) * $attempt);
                    continue;
                }
                throw $e;
            }
        }
    }

    /** Returns every row, as arrays keyed by column name. */
    public static function all(string $sql, array $parameters = array()): array {
        return self::query($sql, $parameters)->fetchAll();
    }

    /** Returns the first row, or null. */
    public static function row(string $sql, array $parameters = array()): ?array {
        $row = self::query($sql, $parameters)->fetch();
        return $row === false ? null : $row;
    }

    /** Returns the first column of the first row, or null. */
    public static function value(string $sql, array $parameters = array()) {
        $value = self::query($sql, $parameters)->fetchColumn();
        return $value === false ? null : $value;
    }

    /** Returns the first column of every row. */
    public static function column(string $sql, array $parameters = array()): array {
        return self::query($sql, $parameters)->fetchAll(PDO::FETCH_COLUMN);
    }

    /** Returns the second column of every row, keyed by the first. */
    public static function pairs(string $sql, array $parameters = array()): array {
        return self::query($sql, $parameters)->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /** Runs a statement and returns how many rows it changed. */
    public static function exec(string $sql, array $parameters = array()): int {
        return self::query($sql, $parameters)->rowCount();
    }

    /** Adds a row and returns its automatic number. */
    public static function insert(string $table, array $row): string {
        $columns = implode(', ', array_map(self::quote(...), array_keys($row)));
        self::query("INSERT INTO {{$table}} ($columns) VALUES (" . self::marks($row) . ')', array_values($row));
        return self::$pdo->lastInsertId();
    }

    /** Adds a row unless one with the same key exists; returns whether it was added. */
    public static function insertIgnore(string $table, array $row): bool {
        $columns = implode(', ', array_map(self::quote(...), array_keys($row)));
        $verb = self::isMysql() ? 'INSERT IGNORE' : 'INSERT OR IGNORE';
        return self::exec("$verb INTO {{$table}} ($columns) VALUES (" . self::marks($row) . ')', array_values($row)) > 0;
    }

    /** Adds a row, or changes the existing one with the same key. */
    public static function upsert(string $table, array $row, array $keys): void {
        $columns = implode(', ', array_map(self::quote(...), array_keys($row)));
        $updates = array();
        foreach (array_keys($row) as $column) {
            if (in_array($column, $keys, true)) { continue; }
            $quoted = self::quote($column);
            $updates[] = self::isMysql() ? "$quoted = VALUES($quoted)" : "$quoted = excluded.$quoted";
        }
        $sql = "INSERT INTO {{$table}} ($columns) VALUES (" . self::marks($row) . ')';
        if (! $updates) {
            self::insertIgnore($table, $row);
            return;
        }
        $sql .= self::isMysql()
                ? ' ON DUPLICATE KEY UPDATE ' . implode(', ', $updates)
                : ' ON CONFLICT (' . implode(', ', array_map(self::quote(...), $keys)) . ') DO UPDATE SET ' . implode(', ', $updates);
        self::query($sql, array_values($row));
    }

    /** Changes the rows that match every given column; returns how many changed. */
    public static function update(string $table, array $changes, array $where): int {
        $set = implode(', ', array_map(static fn ($column) => self::quote($column) . ' = ?', array_keys($changes)));
        $conditions = implode(' AND ', array_map(static fn ($column) => self::quote($column) . ' = ?', array_keys($where)));
        return self::exec("UPDATE {{$table}} SET $set WHERE $conditions", array_merge(array_values($changes), array_values($where)));
    }

    /** Returns "?, ?, ?" for the given values. */
    public static function marks(array $values): string {
        return $values ? implode(', ', array_fill(0, count($values), '?')) : 'NULL';
    }

    public static function quote(string $identifier): string {
        return self::$driver === 'mysql' ? "`$identifier`" : "\"$identifier\"";
    }

    /** Escapes text for use inside a LIKE pattern whose escape character is !. */
    public static function like(string $text): string {
        return strtr($text, array('!' => '!!', '%' => '!%', '_' => '!_'));
    }

    /**
     * Runs the function in a transaction: either everything it does is kept, or nothing.
     *
     * Transactions may be nested; only the outermost one counts.
     */
    public static function transaction(callable $function) {
        $pdo = self::pdo();
        for ($attempt = 1; ; $attempt++) {
            if (self::$depth === 0) { self::begin($pdo); }
            self::$depth++;
            try {
                $result = $function();
                self::$depth--;
                if (self::$depth === 0) { self::$driver === 'mysql' ? $pdo->commit() : $pdo->exec('COMMIT'); }
                return $result;
            } catch (Throwable $e) {
                self::$depth--;
                if (self::$depth === 0) { self::rollBack($pdo); }
                $code = $e instanceof PDOException ? ($e->errorInfo[1] ?? 0) : 0;
                if (self::$depth === 0 && $attempt < 4 && self::$driver === 'mysql' && ($code == 1213 || $code == 1205)) {
                    usleep(random_int(20000, 80000) * $attempt);
                    continue;
                }
                throw $e;
            }
        }
    }

    private static function begin(PDO $pdo): void {
        if (self::$driver === 'mysql') { $pdo->beginTransaction(); return; }
        // Say at once that something will be written. SQLite gives up without waiting if a transaction that began by reading wants to write while others do.
        $pdo->exec('BEGIN IMMEDIATE');
    }

    private static function rollBack(PDO $pdo): void {
        try {
            if (self::$driver !== 'mysql') { $pdo->exec('ROLLBACK'); }
            elseif ($pdo->inTransaction()) { $pdo->rollBack(); }
        } catch (PDOException $e) { } // the database has done so by itself
    }

    /**
     * Waits for a named lock shared by all requests; returns whether it was obtained in time.
     *
     * A request can take the same lock several times, and has to give it back as often. All locks end with
     * the request.
     */
    public static function lock(string $name, int $seconds): bool {
        if (self::isMysql()) { return (int) self::value('SELECT GET_LOCK(?, ?)', array(self::lockName($name), $seconds)) === 1; }
        if (isset(self::$locks[$name])) { self::$locks[$name][1]++; return true; }
        // SQLite has no locks with names, so a file stands for each of them
        $path = Collective_Config::privatePath('locks/' . self::lockName($name));
        Collective_Files::makeDirectory(dirname($path));
        do {
            $file = fopen($path, 'c');
            if (! $file) { throw new Exception('Could not write ' . $path); }
            for ($end = microtime(true) + $seconds; ! flock($file, LOCK_EX | LOCK_NB); usleep(50000)) {
                if (microtime(true) >= $end) { fclose($file); return false; }
            }
            // Old files are cleared away; this one may have been just now
            $isThere = fstat($file)['nlink'] > 0;
            if (! $isThere) { fclose($file); }
        } while (! $isThere);
        ftruncate($file, 0);
        fwrite($file, '1'); // for isFree()
        self::$locks[$name] = array($file, 1);
        return true;
    }

    /** Whether nobody has the lock at this moment. This does not get in the way of those who want it. */
    public static function isFree(string $name): bool {
        if (self::isMysql()) { return (int) self::value('SELECT IS_FREE_LOCK(?)', array(self::lockName($name))) === 1; }
        $path = Collective_Config::privatePath('locks/' . self::lockName($name));
        clearstatcache(true, $path);
        if (isset(self::$locks[$name]) || ! @filesize($path)) { return ! isset(self::$locks[$name]); }
        // Somebody has it, or has ended without giving it back
        if (! self::lock($name, 0)) { return false; }
        self::unlock($name);
        return true;
    }

    public static function unlock(string $name): void {
        if (self::isMysql()) { self::value('SELECT RELEASE_LOCK(?)', array(self::lockName($name))); return; }
        if (! isset(self::$locks[$name]) || --self::$locks[$name][1] > 0) { return; }
        ftruncate(self::$locks[$name][0], 0);
        flock(self::$locks[$name][0], LOCK_UN);
        fclose(self::$locks[$name][0]);
        unset(self::$locks[$name]);
    }

    /** MySQL locks are shared by the whole server and limited to 64 characters. */
    private static function lockName(string $name): string {
        return substr(hash('sha256', Collective_Config::get('db.dsn', '') . self::$prefix . $name), 0, 40);
    }
}
