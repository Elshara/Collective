<?php
namespace Collective;

/**
 * Shows what has been put together, in the order that its owner has chosen.
 *
 *     $collection = make('collection', [], ada()); $a = make('post', ['title' => 'First']); $b = make('post', ['title' => 'Second']);
 *     Link::add($collection->id, 'holds', $b->id, '', 1); Link::add($collection->id, 'holds', $a->id, '', 2);
 *     $html = (string) $collection->word()->more($collection);
 *     strpos($html, 'Second') < strpos($html, 'First')  →  true
 */
return function (Thing $collection): Html {
    $ids = array_map('intval', Db::column('SELECT target FROM {link} WHERE source = ? AND relation = \'holds\' ORDER BY number, id LIMIT 2000', [$collection->id]));
    $view = new View(['kinds' => array_keys(array_filter(Kinds::all(), static fn ($kind) => ! in_array($kind->group, ['inner'], true))), 'ids' => $ids ?: [0], 'sort' => 'given', 'display' => 'cards', 'displays' => ['cards', 'list', 'gallery', 'feed', 'slideshow', 'table'], 'sorts' => ['given', 'newest', 'title', 'best'], 'filters' => [], 'size' => 60, 'icon' => 'library', 'id' => 'collection', 'title' => $collection->title,
        'empty' => 'This collection is still empty. Everything on this network can be added to it: open the menu of a thing and choose “Add to a collection”.'], Page::current()?->query ?? [], $collection->url());
    return Html::div(['data-does' => Person::current()->may('edit', $collection) ? 'arrange' : null, 'data-in' => $collection->id], $view->show());
};
