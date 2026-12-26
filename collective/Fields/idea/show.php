<?php
namespace Collective;

/**
 * Shows links to the ideas, as far as the person may see them.
 *
 *     $rose = make('photo', ['title' => 'Rose']);
 *     (string) (new Field('about', ['type' => 'idea']))->show($rose->id) === "<a href=\"/photos/$rose->id-rose\">Rose</a>"  →  true
 */
return function (Field $field, mixed $value, ?Idea $about = null): Html {
    $ideas = array_filter(Idea::many((array) $value), static fn ($idea) => Person::current()->sees($idea));
    return Html::join(array_map(static fn ($idea) => Html::a(['href' => $idea->url()], $idea->headline()), $ideas), ', ');
};
