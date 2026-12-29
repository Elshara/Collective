<?php
namespace Collective;

/**
 * Returns the idea that had this address before it moved here with its network, or null.
 *
 *     $import = make('import', ['format' => 'json', 'site' => 'old.example', 'options' => ['kinds' => ['article' => 'article']]], cora());
 *     $import->take(['id' => '5', 'kind' => 'article', 'title' => 'Roses', 'text' => 'Red', 'url' => 'https://old.example/articles/5-roses']);
 *     [Idea::formerly('/articles/5-roses')?->title, Idea::formerly('/articles/5-tulips'), Idea::formerly('/')]  →  ['Roses', null, null]
 */
return function (string $address): ?Idea {
    $word = Import::was($address);
    if ($word === '' || $word === '/' || $word[0] !== '/') { return null; }
    $id = Db::value('SELECT v.idea FROM {idea_value} v JOIN {idea} t ON t.id = v.idea WHERE v.field = \'was\' AND v.text = ? AND t.state = \'public\' ORDER BY t.id DESC LIMIT 1', [$word]);
    return $id ? Idea::get((int) $id) : null;
};
