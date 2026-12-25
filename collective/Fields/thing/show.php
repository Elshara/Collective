<?php
namespace Collective;

/**
 * Shows links to the things, as far as the person may see them.
 *
 *     $rose = make('photo', ['title' => 'Rose']);
 *     (string) (new Field('about', ['type' => 'thing']))->show($rose->id) === "<a href=\"/photos/$rose->id-rose\">Rose</a>"  →  true
 */
return function (Field $field, mixed $value, ?Thing $about = null): Html {
    $things = array_filter(Thing::many((array) $value), static fn ($thing) => Person::current()->sees($thing));
    return Html::join(array_map(static fn ($thing) => Html::a(['href' => $thing->url()], $thing->headline()), $things), ', ');
};
