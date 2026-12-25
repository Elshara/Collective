<?php
namespace Collective;

/**
 * Shows a comment, with buttons for reacting and answering.
 *
 *     $post = make('post'); $comment = make('comment', ['parent' => $post->id, 'text' => '<p>True</p>'], ben());
 *     str_contains(Thing::comment($comment), '<p>True</p>')  →  true
 */
return function (Thing $thing): Html {
    $author = $thing->author();
    $person = Person::current();
    $root = $thing->root ? Thing::get($thing->root) : null;
    $mayAnswer = $person->id && $root && Action::fits(Actions::get('reply'), $thing, $person);
    return Html::article(['class' => 'comment', 'id' => "thing-$thing->id", 'data-thing' => $thing->id], Thing::avatar($author),
        Html::div(['class' => 'comment-body'], Html::div(Html::a($author->title, ['href' => $author->id ? $author->url() : null, 'class' => 'name']), $root && $root->person === $thing->person ? [' ', Html::span(t('Author'), ['class' => 'badge'])] : null, $thing->accepted ? [' ', Html::span(['class' => 'badge good'], Icon::show('check'), t('Solution'))] : null, ' ', Html::a(['href' => "#thing-$thing->id", 'class' => 'muted small'], Time::show($thing->published ?: $thing->created)), $thing->edited ? Html::small(' · ', t('edited'), ['class' => 'muted']) : null, $thing->state === 'public' ? null : Html::small(' · ', View::nameOf('state', $thing->state), ['class' => 'muted'])), $thing->contents('body')),
        Html::div(['class' => 'doings', 'data-doings' => $thing->id], $person->id && $person->may('like', $thing) ? Action::button('like', $thing, ['inside' => [($mine = Link::value($person->id, 'likes', $thing->id)) !== null && $mine !== '❤️' ? Html::span($mine, ['class' => 'emoji']) : Icon::show('heart'), $thing->reactions ? Text::number($thing->reactions) : null]]) : ($thing->reactions ? Html::span(['class' => 'muted small'], Icon::show('heart'), ' ', Text::number($thing->reactions)) : null),
            $mayAnswer ? Html::a(['href' => "/do/reply?about=$thing->id", 'class' => 'button', 'data-does' => 'answer', 'rel' => 'nofollow'], Icon::show('reply'), t('Answer')) : null, $thing->menu()));
};
