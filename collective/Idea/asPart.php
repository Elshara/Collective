<?php
namespace Collective;

/**
 * Shows an idea as a part of a page. A text, a list and a button say themselves how they look there; everything else that somebody has put
 * on a page is a card, as in a list. The address of the page with the number of the part leads to it: /welcome#idea-17
 *
 *     $page = make('page', ['title' => 'Welcome'], olivia()); $text = make('text', ['text' => '<p>Hello</p>', 'place' => $page->id], olivia());
 *     (string) $text->asPart()  →  "<div class=\"part part-text\" id=\"idea-$text->id\" data-idea=\"$text->id\"><div class=\"prose\"><p>Hello</p></div></div>"
 *     str_contains(make('post', ['title' => 'Roses'], ada())->asPart(), '<article class="idea kind-post"')  →  true
 *     str_contains(ada()->asPart(), 'person-card')  →  true
 *
 * A part with nothing to show is not there.
 *
 *     make('view', ['title' => 'Photos', 'view' => ['kinds' => ['photo']], 'place' => $page->id], olivia())->asPart()->isEmpty()  →  true
 */
return function (Idea $idea): Html {
    $kind = $idea->word();
    if (! $kind->can('asPart') && ! in_array($idea->kind, ['person', 'space'], true)) { return Idea::card($idea); } // it has its number itself
    $shown = $kind->can('asPart') ? $kind->asPart($idea) : $idea->portrait();
    return $shown->isEmpty() ? $shown : Html::div(['class' => ['part', "part-$idea->kind"], 'id' => "idea-$idea->id", 'data-idea' => $kind->can('asPart') ? $idea->id : null], $shown);
};
