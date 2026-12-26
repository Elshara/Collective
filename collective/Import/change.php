<?php
namespace Collective;

/**
 * Changes a thing that is here already, and remembers how it was, so that the import can be taken back. Tells whether
 * anything is different now.
 *
 *     $post = make('post', ['title' => 'Roses', 'seen' => ['b' => 1, 'a' => 2]], ada());
 *     $import = Thing::make('import', ['options' => []], ada())->save();
 *     $import->change($post, ['title' => 'Roses'])  →  false
 *     $import->change($post, ['title' => 'Red roses', 'tags' => ['garden']])  →  true
 *     [Thing::get($post->id)->title, Db::value('SELECT via FROM {history} WHERE thing = ?', [$post->id]) === "import $import->id"]  →  ['Red roses', true]
 */
return function (Import $import, Thing $thing, array $values): bool {
    $sort = static function (mixed $value) use (&$sort): mixed { if (! is_array($value)) { return is_numeric($value) ? (string) $value : $value; } if (! array_is_list($value)) { ksort($value); } return array_map($sort, $value); };
    $before = Thing::copyOf($thing);
    $thing->set($values);
    [$was, $became] = Thing::diff($before, Thing::copyOf($thing));
    foreach ($became as $name => $value) { if ($name === 'sources' || $sort($value) === $sort($was[$name])) { unset($was[$name], $became[$name]); } }
    if (! $became) { foreach ($before as $name => $value) { $thing->$name = $value; } return false; }
    $thing->again = $import->id;
    $thing->save();
    History::add($import->author(), 'edit', $thing, $was, $became, "import $import->id");
    return true;
};
