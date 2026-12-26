<?php
namespace Collective;

/**
 * Returns the tabs on the page of a person or a space for what is there: the shelf with its albums, folders and the like,
 * and one for each kind of content. Posts are on the first tab, which the page has already. $open is the one that is open.
 *
 *     make('post', [], ada()); make('photo', [], ada()); make('folder', [], ada());
 *     array_map(static fn ($tab) => [$tab[0], $tab[2]], ada()->tabs())  →  ['/@ada/shelf' => ['Shelf', 1], '/@ada/photos' => ['Photos', 1]]
 *
 * Each kind on the shelf has a list of its own as well. It gets a tab when somebody opens it.
 *
 *     array_keys(ada()->tabs('folders'))  →  ['/@ada/shelf', '/@ada/photos', '/@ada/folders']
 *
 * A space shows what can be posted in it, even if nobody has done so yet.
 *
 *     $space = make('space', ['name' => 'gardeners', 'title' => 'Gardeners', 'offers' => ['post', 'photo', 'album']], ada());
 *     array_column($space->tabs(), 3)  →  ['Shelf of Gardeners', 'Photos in Gardeners']
 *     $space->offers = ['post'];
 *     $space->tabs()  →  []
 */
return function (Idea $idea, string $open = ''): array {
    $isSpace = $idea instanceof Space;
    $url = $idea->url();
    $offers = $isSpace ? (array) $idea->offers : [];
    $counts = (new Find($isSpace ? ['place' => $idea->id, 'deep' => true] : ['person' => $idea->id]))->groups('kind', 50);
    $shelf = array_sum($idea->parts()['attached'] ?? []);
    $tabs = $shelf || $open === 'shelf' || array_intersect(array_keys(Kind::shelves()), $offers) ? ["$url/shelf" => [t('Shelf'), 'library', $shelf ?: null, t('Shelf of {name}', ['name' => $idea->title])]] : [];
    foreach ($idea->holds() as $name) {
        $kind = Kinds::get($name);
        if ($name === 'post' || $kind->address !== $open && ($kind->attaches || empty($counts[$name]) && ! in_array($name, $offers, true))) { continue; }
        $tabs["$url/$kind->address"] = [$kind->called('Section'), $kind->icon, $counts[$name] ?? null, $kind->called($isSpace ? 'In' : 'Of', ['place' => $idea->title, 'name' => $idea->title])];
    }
    return $tabs;
};
