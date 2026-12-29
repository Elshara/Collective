<?php
namespace Collective;

/**
 * Fills in what a page needs that is about one idea: title, picture, the way back, what search engines are told, and what
 * stands beside it.
 *
 *     $article = make('article', ['title' => 'Winter', 'text' => '<p>Snow</p>'], ada());
 *     $page = Page::find($article->url()); Page::about($page, $article);
 *     [$page->title, $page->trail, $page->hasHeading]  →  ['Winter', ['/articles' => 'Articles'], false]
 *
 * The way back leads through everything it is in, as far as one may see it.
 *
 *     $folder = make('folder', ['title' => 'Plans', 'audience' => 'me'], ada()); $album = make('album', ['title' => 'Summer', 'place' => $folder->id, 'audience' => 'everyone'], ada()); $photo = make('photo', ['place' => $album->id], ada());
 *     $trail = static function () use ($photo) { $page = Page::find($photo->url()); Page::about($page, $photo); return array_values($page->trail); };
 *     $trail()  →  ['Albums', 'Summer']
 *     Person::current(ada());
 *     $trail()  →  ['Folders', 'Plans', 'Summer']
 *
 * A format that is not in use has no list to which it could lead: what has been made with it before stands for itself.
 *
 *     $page = Page::find(($course = make('course', ['title' => 'Pottery'], ada()))->url()); Page::about($page, $course);
 *     $page->trail  →  []
 *
 * What only points to it is named beside it.
 *
 *     make('collection', ['title' => 'Best of'], ben())->add($article);
 *     $page = Page::find($article->url()); Page::about($page, $article);
 *     [str_contains(Html::join($page->beside), '<h2>Also in</h2>'), str_contains(Html::join($page->beside), '>Best of</a>')]  →  [true, true]
 */
return function (Page $page, Idea $idea): void {
    $kind = $idea->word();
    $page->title = $idea->headline(90);
    $page->description = $idea->summary ?: Text::excerpt($idea->text, 200);
    $page->picture = $idea->picture;
    $page->address = $idea->url();
    $page->hasHeading = false;
    // Ideas from other networks, short remarks and what not everyone can see stay out of search engines
    $page->isIndexed = Idea::isFindable($idea);
    // The way back: the space, the section, and everything around it from the outside in
    $person = Person::current();
    $around = array_filter(array_reverse($idea->above()), static fn ($one) => ! $one instanceof Space && ! $one->parent && $person->sees($one));
    $space = Space::around($idea);
    $first = $around ? $around[array_key_first($around)] : $idea;
    $home = $space && $space->id !== $idea->id && $person->sees($space) ? $space->url() : '';
    $page->trail = $home === '' ? [] : [$home => $space->title];
    $isBuilt = $kind->group === 'building'; // a page, or a list: it stands for itself
    $list = $first->word();
    if (! $first instanceof Person && ! $isBuilt && (! Kind::isFormat($list) || Kind::isOn($list))) { $page->trail["$home/$list->address"] = $list->called('Section'); }
    foreach ($around as $one) { $page->trail[$one->url()] = $one->headline(60); }
    $page->facts[] = Idea::described($idea);
    $author = $idea->author();
    if ($isBuilt) { return; }
    if ($author->id && $idea->kind !== 'person') { $page->beside[] = Html::section(['class' => 'card'], Html::div(['class' => 'by'], Idea::avatar($author), Html::div(['class' => 'grow'], Html::a($author->title, ['href' => $author->leads(), 'class' => 'name']), Html::div("@$author->name", ['class' => 'muted']))), $author->text !== '' && $person->sees($author) ? Html::p(Text::excerpt($author->text, 160), ['class' => 'small']) : null, $author->together()); }
    // Where it is stands above; here are the albums, projects and collections that point to it
    $others = array_slice(array_filter($idea->homes(), static fn ($one) => $one->id !== $idea->place || $idea->parent), 0, 5);
    if ($others) { $page->beside[] = Html::section(['class' => 'card'], Html::h2(t('Also in')), Html::ul(['class' => 'lines'], array_map(static fn ($one) => Idea::line($one), $others))); }
    foreach (Suggest::like($idea) as $part) { $page->beside[] = $part; }
};
