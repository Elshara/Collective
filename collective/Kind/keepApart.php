<?php
namespace Collective;

/**
 * Keeps answers of different kinds apart: a question whose kind of answer has changed gets another name in the program, and so does a new
 * one that is called like one that was taken away. Otherwise a few words would be taken for a formatted text, with everything that
 * somebody has put into them. What has been answered so far is kept, and taken over as far as it fits, see Jobs/turn.php.
 *
 *     $recipe = Idea::make('kind', ['name' => 'recipe', 'title' => 'Recipe', 'plural' => 'Recipes', 'fields' => [['name' => 'words', 'title' => 'Words', 'type' => 'line'], ['name' => 'size', 'title' => 'Size', 'when' => [['words', 'filled']]]]], olivia())->save();
 *     $recipe->fields = [['type' => 'rich'] + $recipe->fields[0], $recipe->fields[1]]; $recipe->save();
 *     [array_column($recipe->fields, 'name'), $recipe->fields[1]['when']]  →  [['words_2', 'size'], [['words_2', 'filled']]]
 *
 * With the kind of answer that it had before, it has its old name again, and with it everything that was answered.
 *
 *     $recipe->fields = [['type' => 'line'] + $recipe->fields[0], $recipe->fields[1]]; $recipe->save();
 *     array_column($recipe->fields, 'name')  →  ['words', 'size']
 */
return function (Idea $kind, array $rows): array {
    $before = $kind->id ? (array) json_decode((string) Db::value('SELECT data FROM {idea} WHERE id = ?', [$kind->id]), true) : [];
    // Every question that has been asked here so far, and those in it: "steps.minutes"
    $all = static function (array $rows, string $in = '') use (&$all): array {
        $found = [];
        foreach ($rows as $row) { if (empty($row['base']) && isset($row['name'])) { $found[$in . $row['name']] = $row; if (! empty($row['fields'])) { $found += $all((array) $row['fields'], "$in$row[name]."); } } }
        return $found;
    };
    $type = static fn (array $row): string => (string) ($row['type'] ?? 'line');
    $was = $all((array) ($before['fields'] ?? []));
    $had = array_map($type, $was) + (array) ($before['_had'] ?? []);
    $fixed = Kind::base((string) $kind->name, (string) $kind->like) + Field::all((string) $kind->like ?: 'any');
    $isFree = static function (string $in, string $name, string $type) use ($had, $kind): bool {
        if (isset($had["$in$name"])) { return $had["$in$name"] === $type; }
        if ($in === '' && Field::taken($name, $type)) { return false; }
        // What the program calls like this has the same kind of answer everywhere. Anything else may have been here before this list began
        return $in === '' && Field::taken($name, '?') || ! Db::value('SELECT 1 FROM {idea} WHERE kind = ? AND data LIKE ? LIMIT 1', [$kind->name, "%\"$name\":%"]);
    };
    $apart = static function (array $rows, string $in = '') use (&$apart, $type, $was, $fixed, $isFree, $kind): array {
        foreach ($rows as $n => $row) {
            $name = (string) ($row['name'] ?? '');
            if (! empty($row['base']) || $name === '' || $in === '' && isset($fixed[$name]) && in_array($row['type'] ?? '', ['', $fixed[$name]->type()->name], true)) { continue; }
            $names = array_column($rows, 'name');
            if (! $isFree($in, $name, $type($row))) {
                $new = Field::name((string) ($row['title'] ?? $name), $type($row), static fn ($try, $of) => ! in_array($try, $names, true) && ($in !== '' || ! Field::taken($try, $of)) && $isFree($in, $try, $of));
                if (isset($was["$in$name"])) { Job::add('turn', ['kind' => $kind->name, 'from' => "$in$name", 'was' => array_intersect_key($was["$in$name"], ['type' => 1, 'options' => 1, 'fields' => 1, 'many' => 1, 'unit' => 1]), 'to' => "$in$new", 'since' => time()]); }
                $rows[$n]['name'] = $new;
                foreach ($rows as $m => $other) {
                    if (! empty($other['when'])) { $rows[$m]['when'] = Condition::renamed((array) $other['when'], $name, $new); }
                    if (! empty($other['formula'])) { $rows[$m]['formula'] = str_replace('{' . $name . '}', '{' . $new . '}', (string) $other['formula']); }
                }
                $name = $new;
            }
            if (! empty($row['fields'])) { $rows[$n]['fields'] = $apart((array) $row['fields'], "$in$name."); }
        }
        return $rows;
    };
    $rows = $apart($rows);
    $kind->_had = array_diff_key($had, $all($rows)) ?: null;
    return $rows;
};
