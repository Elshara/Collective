<?php
namespace Collective;

/**
 * Fills in what a page needs that is about one thing: title, picture, the way back, what search engines are told, and what
 * stands beside it.
 *
 *     $article = make('article', ['title' => 'Winter', 'text' => '<p>Snow</p>'], ada());
 *     $page = Page::find($article->url()); Page::about($page, $article);
 *     [$page->title, $page->trail, $page->hasHeading]  →  ['Winter', ['/articles' => 'Articles'], false]
 */
return function (Page $page, Thing $thing): void {
    $kind = $thing->word();
    $page->title = $thing->headline(90);
    $page->description = $thing->summary ?: Text::excerpt($thing->text, 200);
    $page->picture = $thing->picture;
    $page->address = $thing->url();
    $page->hasHeading = false;
    // Things from other networks, short remarks and what not everyone can see stay out of search engines
    $page->isIndexed = $thing->audience === 'everyone' && $thing->state === 'public' && $thing->origin === '' && ($thing->title !== '' || mb_strlen($page->description) > 40 || $thing->picture !== '');
    $space = Space::around($thing);
    if ($space && $space->id !== $thing->id) { $page->trail = [$space->url() => $space->title, $space->url() . "/$kind->address" => t((string) $kind->plural)]; }
    else { $page->trail = ["/$kind->address" => t((string) $kind->plural)]; }
    $place = $thing->place ? Thing::get($thing->place) : null;
    if ($place && $place->kind !== 'space') { $page->trail[$place->url()] = $place->headline(60); }
    $page->facts[] = Thing::described($thing);
    $author = $thing->author();
    if ($author->id && $thing->kind !== 'person') { $page->beside[] = Html::section(['class' => 'card'], Html::div(['class' => 'by'], Thing::avatar($author), Html::div(['class' => 'grow'], Html::a($author->title, ['href' => $author->url(), 'class' => 'name']), Html::div("@$author->name", ['class' => 'muted']))), $author->text !== '' ? Html::p(Text::excerpt($author->text, 160), ['class' => 'small']) : null, $author->together()); }
    foreach (Suggest::like($thing) as $part) { $page->beside[] = $part; }
};
