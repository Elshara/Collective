<?php
namespace Collective;

/**
 * Shows a comment, with buttons for reacting and answering.
 *
 *     $post = make('post'); $comment = make('comment', ['parent' => $post->id, 'text' => '<p>True</p>'], ben());
 *     str_contains(Idea::comment($comment), '<p>True</p>')  →  true
 *
 * Whoever goes from heading to heading hears who says what.
 *
 *     str_contains(Idea::comment($comment), '<span class="only-heard">: True</span></h3>')  →  true
 */
return function (Idea $idea): Html {
    $author = $idea->author();
    $person = Person::current();
    $root = $idea->root ? Idea::get($idea->root) : null;
    $mayAnswer = $person->id && $root && Action::fits(Actions::get('reply'), $idea, $person);
    $time = $idea->published ?: $idea->created;
    return Html::article(['class' => 'comment', 'id' => "idea-$idea->id", 'data-idea' => $idea->id], Idea::avatar($author),
        Html::div(['class' => 'comment-body'], Html::div(Html::h3(['class' => 'by-name'], Html::a($author->title, ['href' => $author->id ? $author->url() : null, 'class' => 'name']), Html::span(': ' . $idea->headline(60), ['class' => 'only-heard'])), $root && $root->person === $idea->person ? [' ', Html::span(t('Author'), ['class' => 'badge'])] : null, $idea->accepted ? [' ', Html::span(['class' => 'badge good'], Icon::show('check'), t('Solution'))] : null, ' ', Html::a(['href' => "#idea-$idea->id", 'rel' => 'bookmark', 'class' => 'muted small', 'aria-label' => $idea->label(Time::ago($time))], Time::show($time)), $idea->edited ? Html::small(' · ', t('edited'), ['class' => 'muted']) : null, $idea->state === 'public' ? null : Html::small(' · ', View::nameOf('state', $idea->state), ['class' => 'muted'])), $idea->contents('body'), $idea->peek()),
        Html::div(['class' => 'doings', 'data-doings' => $idea->id], $person->id && $person->may('like', $idea) ? Action::button('like', $idea, ['inside' => [($mine = Link::value($person->id, 'likes', $idea->id)) !== null && $mine !== '❤️' ? Html::span($mine, ['class' => 'emoji']) : Icon::show('heart'), $idea->reactions ? Text::number($idea->reactions) : null], 'label' => $idea->label(($mine === null ? t('Like') : t('You reacted with {emoji}. Take it back', ['emoji' => $mine])) . ($idea->reactions ? ' (' . Text::count($idea->reactions, 'One reaction', '{n} reactions') . ')' : ''))]) : ($idea->reactions ? Html::span(['class' => 'muted small'], Icon::show('heart'), ' ', Html::span(Text::number($idea->reactions), ['aria-hidden' => 'true']), Html::span(Text::count($idea->reactions, 'One reaction', '{n} reactions'), ['class' => 'only-heard'])) : null),
            $mayAnswer ? Html::a(['href' => "/do/reply?about=$idea->id", 'class' => 'button', 'data-does' => 'answer', 'rel' => 'nofollow', 'aria-label' => $idea->label(t('Answer'))], Icon::show('reply'), t('Answer')) : null, $idea->menu()));
};
