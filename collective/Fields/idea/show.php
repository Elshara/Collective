<?php
namespace Collective;

/**
 * Shows links to the ideas, as far as the person may see them. The author stands there with a link already, and is only
 * named here.
 *
 *     $rose = make('photo', ['title' => 'Rose']);
 *     (string) (new Field('about', ['type' => 'idea']))->show($rose->id) === "<a href=\"/photos/$rose->id-rose\">Rose</a>"  →  true
 *     (string) (new Field('helpers', ['type' => 'people']))->show([ada()->id, ben()->id], make('step', [], ada()))  →  'Ada, <a href="/@ben">Ben</a>'
 */
return function (Field $field, mixed $value, ?Idea $about = null): Html {
    $ideas = array_filter(Idea::many((array) $value), static fn ($idea) => Person::current()->sees($idea));
    return Html::join(array_map(static fn ($idea) => $about && $idea->id === $about->person ? $idea->headline() : Html::a(['href' => $idea->url()], $idea->headline()), $ideas), ', ');
};
