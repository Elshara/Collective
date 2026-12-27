<?php
namespace Collective;

/**
 * A key with which a program uses the network for somebody. It can never do more than its person, and only what it was made
 * for: reading, or certain actions, with certain kinds of ideas, in certain spaces.
 *
 * While a program is being answered, its key is the current one. Whether something is seen or done is asked in a few places
 * only (Person/sees.php, Person/may.php, Find/visible.php, Idea/save.php), and each of them asks the key as well.
 */
final class Pass extends Folder {

    /** So often can a key be used within so many seconds */
    const MOST = 300, WITHIN = 300;

    public int $id = 0, $person = 0, $created = 0, $used = 0, $expires = 0;
    public string $title = '';
    /** What it may do: "read", "some" (the actions named) or "all" */
    public string $can = 'read';
    /** Names of actions, names of kinds, numbers of spaces; no kinds and no spaces mean all of them */
    public array $actions = [], $kinds = [], $places = [];
    /** Whether somebody has taken it back, and whether its person has seen it */
    public bool $isTaken = false, $isShown = false;

    private static ?Pass $current = null;

    /** Makes a key from its row in the table "pass". */
    public function __construct(array $row) {
        $data = (array) json_decode((string) $row['data'], true);
        foreach (['id', 'person', 'created', 'used', 'expires'] as $name) { $this->$name = (int) $row[$name]; }
        $this->title = (string) $row['title'];
        $this->can = (string) ($data['can'] ?? 'read');
        foreach (['actions', 'kinds', 'places'] as $name) { $this->$name = (array) ($data[$name] ?? []); }
        $this->isTaken = ! empty($data['taken']);
        $this->isShown = ! empty($data['shown']);
    }

    /** Returns the key that is being used, or remembers it; false forgets it. */
    public static function current(Pass|false|null $pass = null): ?Pass {
        if ($pass !== null) { self::$current = $pass ?: null; }
        return self::$current;
    }

    /** Returns whether the current key, if there is one, leaves an idea to its person. */
    public static function reaches(Person $person, Idea $idea): bool {
        return ! self::$current || self::$current->person !== $person->id || self::$current->covers($idea);
    }

    /** Returns whether it can be used now. */
    public function works(): bool {
        return ! $this->isTaken && (! $this->expires || $this->expires > time());
    }

    /** Returns whether it can do less than its person. */
    public function isLimited(): bool {
        return $this->can !== 'all' || $this->kinds || $this->places;
    }

    /** Returns how the history names the way by which something came. There is only room for a few signs. */
    public function way(): string {
        return 'api' . base_convert((string) $this->id, 10, 36);
    }
}
