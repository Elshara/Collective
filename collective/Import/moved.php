<?php
namespace Collective;

/**
 * Finds the new address of a page that a website had before it moved here. Only what administrators have imported counts.
 *
 *     $import = make('import', ['format' => 'wordpress', 'site' => 'old.example', 'options' => ['kinds' => ['article' => 'article']]], cora());
 *     $import->take(['id' => '5', 'kind' => 'article', 'title' => 'Roses', 'text' => 'Red', 'url' => 'https://old.example/2019/Roses/', 'was' => ['https://old.example/?p=5']]);
 *     $url = $import->earlier('5')->url();
 *     [Import::moved('/2019/roses') === $url, Import::moved('/?p=5') === $url, Import::moved('/2019'), Import::moved('/')]  →  [true, true, null, null]
 *     [Import::moved('/author/ada/'), Import::moved('/category/nonsense')]  →  ['/@ada', null]
 */
return static function (string $address): ?string {
    $word = Import::was($address);
    if ($word === '' || $word === '/' || $word[0] !== '/') { return null; }
    $id = Db::value('SELECT v.thing FROM {thing_value} v JOIN {thing} t ON t.id = v.thing WHERE v.field = \'was\' AND v.text = ? AND t.state = \'public\' ORDER BY t.id DESC LIMIT 1', [$word]);
    if ($id) { return Thing::get((int) $id)?->url(); }
    // Lists by tags, categories and authors, as most programs for blogs have them
    if (preg_match('~/(?:tag|tags|category|categories|topics?|labels?|author|authors)/(?:.+/)?([^/?]+)$~', $word, $match)) {
        foreach ([$match[1], strtr($match[1], '-_', '  ')] as $name) { $found = Thing::called('tag', $name) ?? Thing::called('person', $name); if ($found && ($found->kind === 'person' || $found->members)) { return $found->url(); } }
    }
    return null;
};
