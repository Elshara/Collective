<?php
/**
 * The database tables, and how to bring an existing database up to date.
 */
final class Collective_Schema {

    /** Raise this whenever tables() changes, and describe the change in migrate(). */
    const VERSION = 5;

    /**
     * Column types: id = automatic number, big = 64-bit integer, tiny = small integer, num = decimal number,
     * key(n) = short case-sensitive text that can be indexed, name(n) = the same but ignoring case,
     * text = up to 16 MB, blob = up to 16 MB of binary data.
     *
     * Version 2 added the tables of the newer part in collective/: idea, idea_value, idea_search, link, history, notice.
     * Version 3 added pass: devices that show notices, programs that may act for somebody, and other ideas that let something in.
     *
     * Tables and columns that are missing are added by themselves. Nothing is ever removed.
     *
     * title_key and text_key ignore case because the application searches them both ways; a second,
     * case-sensitive comparison is added where case matters (see Collective_ContentQuery).
     */
    private static function tables(): array {
        return array(
            // The newer part (see docs/ARCHITECTURE.md): everything that people make, people themselves, spaces, tags ...
            'idea' => array(
                'columns' => array('id' => 'id', 'kind' => 'key(40)',
                        'person' => 'big', // who has made it
                        'place' => 'big', // the space, album, folder, person or other idea it is in
                        'around' => 'big', // the space in which it is, however deep
                        'gate' => 'big', // the idea that decides who may see this one; 0 if it decides itself
                        'parent' => 'big', 'root' => 'big', // what it answers, and where that conversation started
                        'circle' => 'big', // whose friends or followers may see it: the author of the root
                        'name' => 'name(190)', // its own address, such as "ada", "gardening" or "ada@other.example"
                        'title' => 'name(250)', 'text' => 'text', 'summary' => 'text', 'picture' => 'text',
                        'state' => 'key(12)', 'audience' => 'key(12)', 'language' => 'key(12)',
                        'created' => 'big', 'changed' => 'big', 'published' => 'big', 'active' => 'big', 'ends' => 'big',
                        'replies' => 'big', 'reactions' => 'big', 'shares' => 'big', 'saves' => 'big', 'views' => 'big', 'followers' => 'big', 'members' => 'big',
                        'rating' => 'num', 'score' => 'num', 'latitude' => 'num', 'longitude' => 'num',
                        'origin' => 'key(250)', // address of the original if it comes from another network
                        'data' => 'text', 'revision' => 'big'),
                'indexes' => array('by_kind' => 'kind, state, published', 'by_person' => 'person, state, published', 'by_place' => 'place, state, published',
                        'by_space' => 'around, state, published', 'by_gate' => 'gate',
                        'by_parent' => 'parent, state, published', 'by_root' => 'root', 'by_name' => 'name, kind', 'by_origin' => 'origin',
                        'by_date' => 'state, published', 'by_activity' => 'state, active', 'by_score' => 'state, score')),
            // A copy of the values by which ideas can be filtered and sorted
            'idea_value' => array(
                'columns' => array('idea' => 'big', 'field' => 'key(60)', 'position' => 'big', 'text' => 'name(190)', 'number' => 'num'),
                'primary' => 'idea, field, position',
                'indexes' => array('by_text' => 'field, text', 'by_number' => 'field, number')),
            'idea_search' => array(
                'columns' => array('idea' => 'big', 'words' => 'text'),
                'primary' => 'idea',
                'fulltext' => 'words'),
            // Ada follows Ben, Ben likes a photo, the photo is in an album
            'link' => array(
                'columns' => array('id' => 'id', 'source' => 'big', 'relation' => 'key(24)', 'target' => 'big', 'value' => 'key(100)', 'number' => 'num', 'created' => 'big', 'data' => 'text'),
                'unique' => array('one_each' => 'source, relation, target'),
                'indexes' => array('by_source' => 'source, relation, created', 'by_target' => 'target, relation, created')),
            // Who did what, and how ideas were before
            'history' => array(
                'columns' => array('id' => 'id', 'person' => 'big', 'action' => 'key(40)', 'idea' => 'big', 'place' => 'big', 'via' => 'key(20)', 'happened' => 'big', 'was' => 'text', 'became' => 'text', 'undone' => 'big'),
                'indexes' => array('by_idea' => 'idea, happened', 'by_person' => 'person, happened', 'by_place' => 'place, happened', 'by_date' => 'happened')),
            // What people have been told
            'notice' => array(
                'columns' => array('id' => 'id', 'person' => 'big', 'type' => 'key(40)', 'idea' => 'big', 'actor' => 'big', 'others' => 'big', 'data' => 'text', 'created' => 'big', 'seen' => 'big', 'sent' => 'big'),
                'indexes' => array('by_person' => 'person, created', 'by_idea' => 'idea, seen', 'unseen' => 'person, seen', 'unsent' => 'sent, created')),
            // What lets a device or a program in: "code" is the hash of what it shows, "session" the sign-in it belongs to
            'pass' => array(
                'columns' => array('id' => 'id', 'person' => 'big', 'type' => 'key(20)', 'code' => 'key(64)', 'session' => 'key(64)', 'title' => 'text', 'data' => 'text', 'created' => 'big', 'used' => 'big', 'expires' => 'big'),
                'indexes' => array('by_code' => 'code, type', 'by_person' => 'person, type', 'by_session' => 'session')),
            // Files that people have uploaded, and what the checks have found
            'file' => array(
                'columns' => array('id' => 'id', 'token' => 'key(64)', 'name' => 'text', 'type' => 'key(100)', 'size' => 'big', 'hash' => 'key(64)', 'width' => 'big', 'height' => 'big', 'duration' => 'num',
                        'person' => 'big', 'idea' => 'big', 'state' => 'key(12)', 'report' => 'text', 'data' => 'text', 'created' => 'big'),
                'indexes' => array('by_token' => 'token', 'by_hash' => 'hash', 'by_person' => 'person, created', 'by_idea' => 'idea', 'by_state' => 'state, created')),

            // Every object of the application: topics, photos, comments, members' profile data...
            'content' => array(
                'columns' => array('id' => 'id', 'type' => 'name(64)', 'title' => 'text', 'title_key' => 'name(191)', 'description' => 'text',
                        'contributor' => 'name(64)', 'is_private' => 'tiny', 'created' => 'big', 'updated' => 'big',
                        'attributes' => 'text', 'file_token' => 'key(64)', 'revision' => 'big'),
                'indexes' => array('type_created' => 'type, created', 'type_title' => 'type, title_key', 'contributor' => 'contributor, type, created', 'updated' => 'type, updated')),
            // A searchable copy of each custom attribute in content.attributes
            'content_attribute' => array(
                'columns' => array('content_id' => 'big', 'name' => 'key(96)', 'text_key' => 'name(191)', 'number' => 'num', 'long_text' => 'text'),
                'primary' => 'content_id, name',
                'indexes' => array('by_text' => 'name, text_key', 'by_number' => 'name, number')),
            // Words of each object, for the search box
            'content_search' => array(
                'columns' => array('content_id' => 'big', 'type' => 'name(64)', 'body' => 'text'),
                'primary' => 'content_id',
                'fulltext' => 'body'),
            'content_tag' => array(
                'columns' => array('id' => 'id', 'content_id' => 'big', 'owner' => 'name(64)', 'name' => 'name(120)', 'raw_name' => 'key(191)', 'created' => 'big'),
                'unique' => array('one_each' => 'content_id, owner, name'),
                'indexes' => array('by_name' => 'name', 'by_owner' => 'owner, name')),
            'shape' => array(
                'columns' => array('type' => 'name(64)', 'definition' => 'text'),
                'primary' => 'type'),

            // Accounts. Everything specific to the network, such as answers to profile questions, is in content.
            'account' => array(
                'columns' => array('id' => 'id', 'screen_name' => 'name(64)', 'email' => 'name(191)', 'password' => 'key(255)', 'full_name' => 'text',
                        'birthdate' => 'key(10)', 'gender' => 'key(1)', 'location' => 'text', 'country' => 'key(2)', 'zip' => 'key(20)', 'description' => 'text',
                        'picture' => 'text', 'presence' => 'text', 'verified' => 'tiny', 'upload_token' => 'key(64)', 'created' => 'big', 'updated' => 'big', 'last_seen' => 'big'),
                'unique' => array('screen_name' => 'screen_name', 'email' => 'email')),
            'account_session' => array(
                'columns' => array('id' => 'key(64)', 'screen_name' => 'name(64)', 'created' => 'big', 'last_seen' => 'big', 'expires' => 'big', 'address' => 'key(64)', 'browser' => 'text'),
                'primary' => 'id',
                'indexes' => array('screen_name' => 'screen_name', 'expires' => 'expires')),
            // Failed sign-ins and other attempts that are limited per address or account
            'attempt' => array(
                'columns' => array('id' => 'id', 'action' => 'key(40)', 'subject' => 'key(64)', 'happened' => 'big'),
                'indexes' => array('lookup' => 'action, subject, happened', 'happened' => 'happened')),
            'contact' => array(
                'columns' => array('owner' => 'name(64)', 'contact' => 'name(64)', 'relationship' => 'key(16)', 'created' => 'big', 'updated' => 'big'),
                'primary' => 'owner, contact',
                'indexes' => array('reverse' => 'contact, relationship', 'forward' => 'owner, relationship')),

            // Mailing lists: "everyone", "followers of this topic"...
            'member_set' => array(
                'columns' => array('name' => 'key(191)', 'owner' => 'name(64)', 'created' => 'big'),
                'primary' => 'name'),
            'member_set_label' => array(
                'columns' => array('label' => 'key(191)', 'set_name' => 'key(191)'),
                'primary' => 'label, set_name',
                'indexes' => array('set_name' => 'set_name')),
            'member_set_entry' => array(
                'columns' => array('set_name' => 'key(191)', 'member' => 'name(64)', 'created' => 'big'),
                'primary' => 'set_name, member',
                'indexes' => array('member' => 'member')),

            // Single-use links, e.g., for choosing a new password. Only a hash of each is kept.
            'token' => array(
                'columns' => array('id' => 'key(64)', 'purpose' => 'key(40)', 'subject' => 'name(191)', 'data' => 'text', 'expires' => 'big'),
                'primary' => 'id',
                'indexes' => array('subject' => 'purpose, subject', 'expires' => 'expires')),
            'invitation' => array(
                'columns' => array('id' => 'key(64)', 'author' => 'name(64)', 'recipient' => 'name(191)', 'name' => 'text',
                        'label' => 'key(191)', 'max_use' => 'big', 'used' => 'big', 'created' => 'big'),
                'primary' => 'id',
                'indexes' => array('author' => 'author, recipient', 'label' => 'label, created')),

            // Messages between members. Each has one text and one copy per mailbox that holds it.
            'message' => array(
                'columns' => array('id' => 'id', 'sender' => 'name(64)', 'recipients' => 'text', 'type' => 'key(64)', 'subject' => 'text', 'body' => 'text', 'in_reply_to' => 'big', 'created' => 'big'),
                'indexes' => array('sender' => 'sender, created')),
            'message_copy' => array(
                'columns' => array('id' => 'id', 'message_id' => 'big', 'owner' => 'name(64)', 'folder' => 'key(20)', 'is_read' => 'tiny', 'is_replied' => 'tiny', 'created' => 'big'),
                'indexes' => array('mailbox' => 'owner, folder, created', 'message' => 'message_id')),

            // Work postponed until after the page has been sent
            'job' => array(
                'columns' => array('id' => 'id', 'owner' => 'name(64)', 'url' => 'text', 'content_type' => 'text', 'body' => 'text', 'run_after' => 'big', 'claimed' => 'big', 'claim' => 'key(40)', 'attempts' => 'big', 'last_error' => 'text', 'created' => 'big'),
                'indexes' => array('due' => 'run_after, claimed')),
            'mail_queue' => array(
                'columns' => array('id' => 'id', 'priority' => 'tiny', 'recipient' => 'text', 'subject' => 'text', 'headers' => 'text', 'body' => 'text', 'run_after' => 'big', 'claimed' => 'big', 'claim' => 'key(40)', 'attempts' => 'big', 'last_error' => 'text', 'created' => 'big', 'sent' => 'big'),
                'indexes' => array('due' => 'sent, priority, run_after')),

            'cache' => array(
                'columns' => array('id' => 'key(64)', 'data' => 'blob', 'created' => 'big'),
                'primary' => 'id',
                'indexes' => array('created' => 'created')),
            'cache_label' => array(
                'columns' => array('label' => 'key(64)', 'cache_id' => 'key(64)'),
                'primary' => 'label, cache_id',
                'indexes' => array('cache_id' => 'cache_id')),

            // Each widget's configuration, and settings of the platform itself
            'setting' => array(
                'columns' => array('name' => 'key(191)', 'value' => 'text'),
                'primary' => 'name'),
            // Old addresses that lead to new ones
            'redirect' => array(
                'columns' => array('path' => 'key(191)', 'target' => 'text', 'created' => 'big'),
                'primary' => 'path'),
        );
    }

    /** Names of all tables, without the prefix. */
    public static function tableNames(): array {
        return array_keys(self::tables());
    }

    /** Creates whatever is missing. Safe to repeat. */
    public static function install(): void {
        foreach (self::tables() as $name => $table) { self::create($name, $table); }
        Collective_Settings::set('schema', self::VERSION);
    }

    /** Brings the database up to date after the files have been replaced by a newer release. */
    public static function upgrade(): void {
        if ((int) Collective_Settings::get('schema') === self::VERSION) { return; }
        if (! Collective_Db::lock('schema', 30)) { return; }
        try {
            self::install();
        } finally {
            Collective_Db::unlock('schema');
        }
    }

    /** Removes every table. Used by the tests. */
    public static function drop(): void {
        foreach (self::tableNames() as $name) { Collective_Db::pdo()->exec(Collective_Db::expand("DROP TABLE IF EXISTS {{$name}}")); }
    }

    private static function create(string $name, array $table): void {
        $mysql = Collective_Db::isMysql();
        $lines = array();
        foreach ($table['columns'] as $column => $type) { $lines[] = Collective_Db::quote($column) . ' ' . self::type($type, $mysql); }
        if (isset($table['primary'])) { $lines[] = 'PRIMARY KEY (' . self::columns($table['primary']) . ')'; }
        $indexes = array();
        foreach (array('unique' => 'UNIQUE ', 'indexes' => '') as $kind => $word) {
            foreach ($table[$kind] ?? array() as $index => $columns) {
                if ($mysql) { $lines[] = "{$word}KEY `$index` (" . self::columns($columns) . ')'; }
                else { $indexes[] = "CREATE {$word}INDEX IF NOT EXISTS \"" . trim(Collective_Db::expand("{{$name}}")) . "_$index\" ON {{$name}} (" . self::columns($columns) . ')'; }
            }
        }
        if ($mysql && isset($table['fulltext'])) { $lines[] = 'FULLTEXT KEY `words` (' . self::columns($table['fulltext']) . ')'; }
        $sql = "CREATE TABLE IF NOT EXISTS {{$name}} (\n  " . implode(",\n  ", $lines) . "\n)"
                . ($mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC' : '');
        Collective_Db::pdo()->exec(Collective_Db::expand($sql));
        // An older version of the table may lack columns that have been added since
        $has = array_map('strtolower', $mysql ? Collective_Db::pdo()->query(Collective_Db::expand("SHOW COLUMNS FROM {{$name}}"))->fetchAll(PDO::FETCH_COLUMN)
                : array_column(Collective_Db::pdo()->query(Collective_Db::expand("PRAGMA table_info({{$name}})"))->fetchAll(PDO::FETCH_ASSOC), 'name'));
        foreach ($table['columns'] as $column => $type) {
            if (! in_array(strtolower($column), $has, true)) { Collective_Db::pdo()->exec(Collective_Db::expand("ALTER TABLE {{$name}} ADD COLUMN ") . Collective_Db::quote($column) . ' ' . self::type($type, $mysql)); }
        }
        foreach ($indexes as $index) { Collective_Db::pdo()->exec(Collective_Db::expand($index)); }
        if (! $mysql) { return; }
        // The same for its indexes; MySQL has no "if not exists" for them
        $known = array_column(Collective_Db::pdo()->query(Collective_Db::expand("SHOW INDEX FROM {{$name}}"))->fetchAll(PDO::FETCH_ASSOC), 'Key_name');
        foreach ($table['indexes'] ?? array() as $index => $columns) {
            if (! in_array($index, $known, true)) { Collective_Db::pdo()->exec(Collective_Db::expand("ALTER TABLE {{$name}} ADD KEY `$index` (" . self::columns($columns) . ')')); }
        }
    }

    private static function columns(string $list): string {
        return implode(', ', array_map(static fn ($column) => Collective_Db::quote(trim($column)), explode(',', $list)));
    }

    private static function type(string $type, bool $mysql): string {
        if (preg_match('/^(key|name)\((\d+)\)$/', $type, $match)) {
            if (! $mysql) { return 'TEXT' . ($match[1] === 'name' ? ' COLLATE NOCASE' : '') . " NOT NULL DEFAULT ''"; }
            return "VARCHAR($match[2]) CHARACTER SET utf8mb4 COLLATE " . ($match[1] === 'name' ? 'utf8mb4_general_ci' : 'utf8mb4_bin') . " NOT NULL DEFAULT ''";
        }
        switch ($type) {
            case 'id':   return $mysql ? 'BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
            case 'big':  return $mysql ? 'BIGINT NOT NULL DEFAULT 0' : 'INTEGER NOT NULL DEFAULT 0';
            case 'tiny': return $mysql ? 'TINYINT NOT NULL DEFAULT 0' : 'INTEGER NOT NULL DEFAULT 0';
            case 'num':  return $mysql ? 'DECIMAL(24,6) NULL' : 'REAL NULL';
            case 'text': return $mysql ? 'MEDIUMTEXT NULL' : 'TEXT NULL';
            case 'blob': return $mysql ? 'MEDIUMBLOB NULL' : 'BLOB NULL';
        }
        throw new Exception("Unknown column type $type");
    }
}
