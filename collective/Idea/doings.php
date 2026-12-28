<?php
namespace Collective;

/**
 * Makes the row of buttons below an idea: react, comment, share, save. Each shows whether one has used it already.
 *
 *     $post = make('post', [], ada()); Link::add(ben()->id, 'likes', $post->id, '❤️'); $post->recount();
 *     Person::current(ben());
 *     substr_count(Idea::doings($post), 'aria-pressed="true"')  →  1
 *     Person::current(false);
 *     substr_count(Idea::doings($post), '<form')  →  0
 *
 * Each of them is there only as far as whoever has built the format wants it. What they have built themselves stands above: see Button::row().
 *
 *     make('kind', ['name' => 'wish', 'title' => 'Wish', 'plural' => 'Wishes', 'talk' => false, 'reacts' => false, 'sharing' => false, 'saving' => false], olivia());
 *     Idea::doings(make('wish', [], ada()))->isEmpty()  →  true
 */
return function (Idea $idea): Html {
    $person = Person::current();
    $kind = $idea->word();
    $parts = [];
    $counts = $idea->reactions ? Link::count($idea->id, 'likes') : [];
    $faces = $counts ? Html::span(['class' => 'reactions', 'aria-hidden' => 'true'], array_slice(array_keys($counts), 0, 3)) : null;
    $number = static fn (int $n) => $n ? Html::span(Text::number($n)) : null;
    $reactions = Text::count($idea->reactions, 'One reaction', '{n} reactions');
    $talk = $kind->talk ? Actions::get('reply')->called($idea->replies ? 'count' : 'Do', ['n' => $idea->replies], $idea) : '';
    if (! $person->id) {
        // Guests see what others think. Every button leads to signing in, and back to here
        if ($idea->reactions) { $parts[] = Html::a(['href' => "/reactions?of=$idea->id", 'class' => 'button', 'data-does' => 'ask', 'aria-label' => $idea->label($reactions)], $faces, Html::span($reactions)); }
        if ($kind->talk) { $parts[] = Html::a(['href' => $idea->url() . '#talk', 'class' => 'button', 'aria-label' => $idea->label($talk)], Icon::show('message-circle'), $talk); }
        if ($kind->sharing !== false) { $parts[] = Html::a(['href' => "/share?about=$idea->id", 'class' => 'button', 'data-does' => 'ask', 'rel' => 'nofollow', 'aria-label' => $idea->label(t('Share'))], Icon::show('share-2'), t('Share')); }
        return $parts ? Html::div(['class' => 'doings', 'data-doings' => $idea->id], $parts) : Html::raw('');
    }
    if ($kind->reacts && $person->may('like', $idea)) {
        $mine = Link::value($person->id, 'likes', $idea->id);
        $parts[] = Action::button('like', $idea, ['inside' => [$mine !== null && $mine !== '❤️' ? Html::span($mine, ['class' => 'emoji']) : Icon::show('heart'), $number($idea->reactions)], 'label' => $idea->label($mine === null ? t('Like') : t('You reacted with {emoji}. Take it back', ['emoji' => $mine])), 'values' => $mine === null ? [] : ['value' => $mine]]);
        $parts[] = Html::a(['href' => "/reactions?of=$idea->id", 'class' => 'button', 'data-does' => 'ask', 'aria-label' => $idea->label($idea->reactions ? t('{reactions}, choose one or see who', ['reactions' => $reactions]) : t('Choose a reaction'))], $faces ?? Icon::show('smile'));
    }
    if ($kind->talk) { $parts[] = Html::a(['href' => $idea->url() . '#talk', 'class' => 'button', 'aria-label' => $idea->label($talk)], Icon::show('message-circle'), $number($idea->replies)); }
    if (Action::fits(Actions::get('share'), $idea, $person)) { $parts[] = Html::a(['href' => "/share?about=$idea->id", 'class' => 'button', 'data-does' => 'ask', 'aria-label' => $idea->label($idea->shares ? Text::count($idea->shares, 'Share, once so far', 'Share, {n} times so far') : t('Share'))], Icon::show('repeat-2'), $number($idea->shares)); }
    if ($idea->kind !== 'comment' && $kind->saving !== false) { $parts[] = Action::button('save', $idea, ['inside' => Icon::show('bookmark')]); }
    return $parts ? Html::div(['class' => 'doings', 'data-doings' => $idea->id], $parts) : Html::raw('');
};
