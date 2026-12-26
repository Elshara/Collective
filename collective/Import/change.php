<?php
namespace Collective;

/**
 * Changes an idea that is here already, and remembers how it was, so that the import can be taken back. Tells whether
 * anything is different now.
 *
 *     $post = make('post', ['title' => 'Roses', 'seen' => ['b' => 1, 'a' => 2]], ada());
 *     $import = Idea::make('import', ['options' => []], ada())->save();
 *     $import->change($post, ['title' => 'Roses'])  →  false
 *     $import->change($post, ['title' => 'Red roses', 'tags' => ['garden']])  →  true
 *     [Idea::get($post->id)->title, Db::value('SELECT via FROM {history} WHERE idea = ?', [$post->id]) === "import $import->id"]  →  ['Red roses', true]
 */
return function (Import $import, Idea $idea, array $values): bool {
    $sort = static function (mixed $value) use (&$sort): mixed { if (! is_array($value)) { return is_numeric($value) ? (string) $value : $value; } if (! array_is_list($value)) { ksort($value); } return array_map($sort, $value); };
    $before = Idea::copyOf($idea);
    $idea->set($values);
    [$was, $became] = Idea::diff($before, Idea::copyOf($idea));
    foreach ($became as $name => $value) { if ($name === 'sources' || $sort($value) === $sort($was[$name])) { unset($was[$name], $became[$name]); } }
    if (! $became) { foreach ($before as $name => $value) { $idea->$name = $value; } return false; }
    $idea->again = $import->id;
    $idea->save();
    History::add($import->author(), 'edit', $idea, $was, $became, "import $import->id");
    return true;
};
