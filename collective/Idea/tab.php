<?php
namespace Collective;

/**
 * Returns the list behind one of the tabs of a person or a space, see tabs.php; null if there is none of this name. Whoever
 * may add something finds the button for it there.
 *
 *     $folder = make('folder', [], ada()); make('folder', ['place' => $folder->id], ada()); make('photo', [], ada());
 *     [ada()->tab('shelf')->count(), ada()->tab('folders')->count(), ada()->tab('photos')->count(), ada()->tab('nothing')]  →  [1, 2, 1, null]
 *     [ada()->tab('photos')->facts['title'], ada()->tab('photos')->facts['adds']->isEmpty()]  →  ['Ada’s photos', true]
 *     Person::current(ada());
 *     str_contains(ada()->tab('photos')->facts['adds'], '/do/publish?kind=photo')  →  true
 *
 * What is attached to a space has a list there, too, even if it cannot be posted there otherwise.
 *
 *     $space = make('space', ['title' => 'Gardeners', 'offers' => ['post']], ada()); make('album', ['place' => $space->id], ada());
 *     [$space->tab('albums')->count(), $space->tab('photos')]  →  [1, null]
 */
return function (Idea $idea, string $tab, array $chosen = []): ?View {
    $address = $idea->url() . "/$tab";
    if ($tab === 'shelf') {
        $adds = Action::fits(Actions::get('attach'), $idea) ? Action::button('attach', $idea, ['class' => 'main-button']) : null;
        return new View($idea->within(['kinds' => array_keys(Kind::shelves()) ?: ['any'], 'title' => t('Shelf of {name}', ['name' => $idea->title]), 'icon' => 'library', 'display' => 'cards', 'size' => 24, 'adds' => $adds, 'empty' => 'There is nothing on this shelf yet.']), $chosen, $address);
    }
    foreach ($idea->holds() as $name) {
        $kind = Kinds::get($name);
        if ($kind->address !== $tab) { continue; }
        $where = $idea instanceof Space ? ['place' => $idea->id, 'deep' => true] : ['person' => $idea->id];
        return new View($where + ['kinds' => [$name], 'title' => $kind->called($idea instanceof Space ? 'In' : 'Of', ['place' => $idea->title, 'name' => $idea->title]), 'icon' => $kind->icon, 'sort' => $kind->sort ?? 'newest', 'display' => $kind->display ?? 'cards', 'size' => 24, 'adds' => Kind::button($kind, $idea)], $chosen, $address);
    }
    return null;
};
