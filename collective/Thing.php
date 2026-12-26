<?php
namespace Collective;

/**
 * A thing: a post, a photo, a comment, a space, a person, a list ...
 *
 * $thing->title reads a value, whether it has a column of its own or belongs to a field that somebody has added.
 * $thing->title = '…' changes it; $thing->save() keeps the change.
 */
class Thing extends Folder {

    /** Columns of the table and their values for a new thing. All other values are in $data. */
    const COLUMNS = ['id' => 0, 'kind' => '', 'person' => 0, 'place' => 0, 'parent' => 0, 'root' => 0, 'circle' => 0, 'around' => 0, 'gate' => 0, 'name' => '',
        'title' => '', 'text' => '', 'summary' => '', 'picture' => '', 'state' => 'public', 'audience' => '', 'language' => '',
        'created' => 0, 'changed' => 0, 'published' => 0, 'active' => 0, 'ends' => 0,
        'replies' => 0, 'reactions' => 0, 'shares' => 0, 'saves' => 0, 'views' => 0, 'followers' => 0, 'members' => 0,
        'rating' => null, 'score' => null, 'latitude' => null, 'longitude' => null, 'origin' => '', 'revision' => 0];

    /** "away": would be public, but what it is in cannot be seen at the moment. See inherit.php */
    const STATES = ['public', 'draft', 'waiting', 'scheduled', 'hidden', 'away', 'deleted'];

    private array $row = self::COLUMNS;

    /** Values of the fields that have no column of their own */
    public array $data = [];

    /** The number that a new thing would like to have, if it is free: when a network moves */
    public ?int $wish = null;

    /** How much is in the things of a list, see tally.php: id => [kind => number] */
    public static array $tallies = [];

    /** Things that this request has read already: id => Thing */
    private static array $known = [];

    /** @param array $row  a row of the table, or some of its columns */
    final public function __construct(array $row = []) {
        foreach (array_intersect_key($row, self::COLUMNS) as $name => $value) { $this->put($name, $value); }
        $data = $row['data'] ?? [];
        $this->data = is_array($data) ? $data : (array) json_decode((string) $data, true);
    }

    public function __get(string $name): mixed {
        return array_key_exists($name, self::COLUMNS) ? $this->row[$name] : ($this->data[$name] ?? null);
    }

    public function __set(string $name, mixed $value): void {
        // Somebody has chosen who may see it: from now on it follows nothing else. An empty value takes the choice back
        if ($name === 'audience') { $this->row['gate'] = 0; }
        if (array_key_exists($name, self::COLUMNS)) { $this->put($name, $value); }
        elseif ($value === null || $value === '' || $value === []) { unset($this->data[$name]); }
        else { $this->data[$name] = $value; }
    }

    public function __isset(string $name): bool {
        return $this->__get($name) !== null;
    }

    /** Returns the columns for the table. */
    final public function row(): array {
        return $this->row;
    }

    /** Remembers a thing for the rest of the request, or finds one that has been remembered. */
    final public static function known(int $id, Thing|false|null $thing = null): ?Thing {
        if ($thing === false) { unset(self::$known[$id]); return null; }
        if ($thing) { self::$known[$id] = $thing; }
        return self::$known[$id] ?? null;
    }

    /** Forgets all remembered things. */
    final public static function forget(): void {
        self::$known = self::$tallies = [];
        Link::forget();
        Person::current(false);
        Words::forget();
    }

    private function put(string $name, mixed $value): void {
        $default = self::COLUMNS[$name];
        if (is_int($default)) { $value = (int) $value; }
        elseif ($default === null) { $value = $value === null || $value === '' ? null : (float) $value; }
        else { $value = (string) $value; }
        $this->row[$name] = $value;
    }
}
