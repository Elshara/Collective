<?php
namespace Collective;

/**
 * A folder of words, such as Kinds, Fields or Actions: what exists of something. A word is an array of facts in a file of
 * its own; owners and members can add words on the screen, which are kept as ideas.
 */
abstract class Words {

    /** Kind of the ideas with which people add words to this folder, or null if only programmers can add some */
    const MADE = null;

    /** Kinds of all ideas that are words */
    const KINDS = ['kind', 'role', 'action', 'measure', 'reaction', 'view', 'automation', 'outlet'];

    private static array $words = [];

    /** What has been found out about the words, until one of them changes: see Kind/holds.php */
    public static array $kept = [];

    /** Returns a word. */
    public static function get(string $name): Word {
        return self::find($name) ?? throw new \OutOfBoundsException('There is no word ' . substr(static::class, 11) . '/' . $name);
    }

    /** Returns a word, or null if there is none with this name. */
    public static function find(string $name): ?Word {
        $folder = substr(static::class, 11);
        if (isset(self::$words[$folder][$name])) { return self::$words[$folder][$name]; }
        $facts = Reader::facts($folder, $name);
        if ($own = static::made()[$name] ?? null) {
            // Something that people have added, or their changes to something that exists
            if (isset($own['fields'])) { $own['fields'] = Field::merge($facts['fields'] ?? [], $own['fields'], true); }
            $facts = array_filter($own, static fn ($value) => $value !== null && $value !== '') + ($facts ?? []);
        }
        return $facts === null ? null : self::$words[$folder][$name] = new Word($folder, $name, $facts);
    }

    public static function exists(string $name): bool {
        return self::find($name) !== null;
    }

    /** Returns the names of all words, without the one that the others are based on. */
    public static function names(): array {
        return array_values(array_diff(array_unique(array_merge(Reader::names(substr(static::class, 11)), array_keys(static::made()))), ['any']));
    }

    /** Returns all words: name => Word. */
    public static function all(): array {
        $words = [];
        foreach (static::names() as $name) { $words[$name] = static::get($name); }
        return $words;
    }

    /** Forgets the words that have been read, after somebody has added or changed one. */
    public static function forget(): void {
        self::$words = self::$kept = [];
        Idea::words('', true);
    }

    /** Returns the facts of the words that people have added: name => facts. */
    protected static function made(): array {
        return static::MADE === null ? [] : Idea::words(static::MADE);
    }
}
