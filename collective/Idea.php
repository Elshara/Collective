<?php
namespace Collective;

/**
 * An idea: a post, a photo, a comment, a space, a person, a list ...
 *
 * $idea->title reads a value, whether it has a column of its own or belongs to a field that somebody has added.
 * $idea->title = '…' changes it; $idea->save() keeps the change.
 */
class Idea extends Folder {

    /** Columns of the table and their values for a new idea. All other values are in $data. */
    const COLUMNS = ['id' => 0, 'kind' => '', 'person' => 0, 'place' => 0, 'parent' => 0, 'root' => 0, 'circle' => 0, 'around' => 0, 'gate' => 0, 'name' => '',
        'title' => '', 'text' => '', 'summary' => '', 'picture' => '', 'state' => 'public', 'audience' => '', 'language' => '',
        'created' => 0, 'changed' => 0, 'published' => 0, 'active' => 0, 'ends' => 0,
        'replies' => 0, 'reactions' => 0, 'shares' => 0, 'saves' => 0, 'views' => 0, 'followers' => 0, 'members' => 0,
        'rating' => null, 'score' => null, 'latitude' => null, 'longitude' => null, 'origin' => '', 'revision' => 0];

    /** What is counted by recount.php and nowhere else: several people can add to it at the same moment, so save.php leaves it alone */
    const COUNTS = ['replies', 'reactions', 'shares', 'saves', 'views', 'followers', 'members', 'rating', 'score'];

    /**
     * Names under which the program keeps something for itself in $data. They are no fields, and no field of somebody's own
     * can have one of them (see Field/taken.php). Any further name of this sort begins with an underscore.
     */
    const INNER = ['accepted', 'again', 'allows', 'alone', 'away', 'before', 'begun', 'by', 'came', 'currency', 'deleted', 'digest', 'edited', 'featured', 'fills', 'first', 'groups', 'held', 'hello', 'hidden', 'like', 'locked', 'look', 'mail', 'moved',
        'names', 'notices', 'open', 'passes', 'pinned', 'position', 'quiet', 'reading', 'reminded', 'role', 'rules', 'said', 'second', 'second_used', 'servers', 'shared', 'shortcuts', 'solution', 'sources', 'spare', 'starts', 'time_zone', 'until', 'usual', 'verified', 'was',
        'ways', 'who', 'why'];

    /** "away": would be public, but what it is in cannot be seen at the moment. See inherit.php */
    const STATES = ['public', 'draft', 'waiting', 'scheduled', 'hidden', 'away', 'deleted'];

    private array $row = self::COLUMNS;

    /** Values of the fields that have no column of their own */
    public array $data = [];

    /** The number that a new idea would like to have, if it is free: when a network moves */
    public ?int $wish = null;

    /** How much somebody finds in the ideas of a list, see tally.php: number of the person => [id => [kind => number]] */
    public static array $tallies = [];

    /** The field by which the list that is being shown is divided: what stands above a group is not said again in each of its lines */
    public static string $group = '';

    /** Ideas that this request has read already: id => Idea */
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
        // Its turn among others was made for the place that it leaves
        if ($name === 'place' && $this->row['place'] && $this->row['place'] !== (int) $value) { unset($this->data['position']); }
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

    /** Remembers an idea for the rest of the request, or finds one that has been remembered. */
    final public static function known(int $id, Idea|false|null $idea = null): ?Idea {
        if ($idea === false) { unset(self::$known[$id]); return null; }
        if ($idea) { self::$known[$id] = $idea; }
        return self::$known[$id] ?? null;
    }

    /** Forgets all remembered ideas. */
    final public static function forget(): void {
        self::$known = self::$tallies = Button::$counts = [];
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
