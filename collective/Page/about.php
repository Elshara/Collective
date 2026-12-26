<?php
namespace Collective;

/**
 * Fills in what a page needs that is about one idea: title, picture, the way back, what search engines are told, and what
 * stands beside it.
 *
 *     $article = make('article', ['title' => 'Winter', 'text' => '<p>Snow</p>'], ada());
 *     $page = Page::find($article->url()); Page::about($page, $article);
 *     [$page->title, $page->trail, $page->hasHeading]  →  ['Winter', ['/articles' => 'Articles'], false]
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
    $space = Space::around($idea);
    if ($space && $space->id !== $idea->id) { $page->trail = [$space->url() => $space->title, $space->url() . "/$kind->address" => t((string) $kind->plural)]; }
    else { $page->trail = ["/$kind->address" => t((string) $kind->plural)]; }
    $place = $idea->place ? Idea::get($idea->place) : null;
    if ($place && $place->kind !== 'space') { $page->trail[$place->url()] = $place->headline(60); }
    $page->facts[] = Idea::described($idea);
    $author = $idea->author();
    if ($author->id && $idea->kind !== 'person') { $page->beside[] = Html::section(['class' => 'card'], Html::div(['class' => 'by'], Idea::avatar($author), Html::div(['class' => 'grow'], Html::a($author->title, ['href' => $author->url(), 'class' => 'name']), Html::div("@$author->name", ['class' => 'muted']))), $author->text !== '' ? Html::p(Text::excerpt($author->text, 160), ['class' => 'small']) : null, $author->together()); }
    foreach (Suggest::like($idea) as $part) { $page->beside[] = $part; }
};
