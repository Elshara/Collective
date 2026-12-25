<?php
namespace Collective;

/**
 * Makes the row of buttons below a thing: react, comment, share, save. Each shows whether one has used it already.
 *
 *     $post = make('post', [], ada()); Link::add(ben()->id, 'likes', $post->id, '❤️'); $post->recount();
 *     Person::current(ben());
 *     substr_count(Thing::doings($post), 'aria-pressed="true"')  →  1
 *     Person::current(false);
 *     substr_count(Thing::doings($post), '<form')  →  0
 */
return function (Thing $thing): Html {
    $person = Person::current();
    $kind = $thing->word();
    if (! $kind->reactions && ! $kind->replies) { return Html::raw(''); }
    $counts = $thing->reactions ? Link::count($thing->id, 'likes') : [];
    $faces = $counts ? Html::span(['class' => 'reactions', 'aria-hidden' => 'true'], array_slice(array_keys($counts), 0, 3)) : null;
    $number = static fn (int $n) => $n ? Html::span(Text::number($n)) : null;
    $parts = [];
    if (! $person->id) {
        // Guests see what others think. Every button leads to signing in, and back to here
        if ($thing->reactions) { $parts[] = Html::a(['href' => "/reactions?of=$thing->id", 'class' => 'button', 'data-does' => 'ask'], $faces, Html::span(Text::count($thing->reactions, 'One reaction', '{n} reactions'))); }
        if ($kind->replies) { $parts[] = Html::a(['href' => $thing->url() . '#talk', 'class' => 'button'], Icon::show('message-circle'), $thing->replies ? Text::count($thing->replies, 'One comment', '{n} comments') : t('Comment')); }
        $parts[] = Html::button(['type' => 'button', 'data-does' => 'send', 'data-address' => $thing->url(true), 'data-title' => $thing->headline(), 'hidden' => true], Icon::show('send'), t('Send'));
        return Html::div(['class' => 'doings', 'data-doings' => $thing->id], $parts);
    }
    if ($kind->reactions && $person->may('like', $thing)) {
        $mine = Link::value($person->id, 'likes', $thing->id);
        $parts[] = Action::button('like', $thing, ['inside' => [$mine !== null && $mine !== '❤️' ? Html::span($mine, ['class' => 'emoji']) : Icon::show('heart'), $number($thing->reactions)], 'label' => $mine === null ? t('Like') : t('You reacted with {emoji}. Take it back', ['emoji' => $mine]), 'values' => $mine === null ? [] : ['value' => $mine]]);
        $parts[] = Html::a(['href' => "/reactions?of=$thing->id", 'class' => 'button', 'data-does' => 'ask', 'aria-label' => $thing->reactions ? t('Choose another reaction; see who reacted') : t('Choose a reaction')], $faces ?? Icon::show('smile'));
    }
    if ($kind->replies) { $parts[] = Html::a(['href' => $thing->url() . '#talk', 'class' => 'button', 'aria-label' => $thing->replies ? Text::count($thing->replies, 'One comment', '{n} comments') : t('Comment')], Icon::show('message-circle'), $number($thing->replies)); }
    if (Action::fits(Actions::get('share'), $thing, $person)) { $parts[] = Html::a(['href' => "/do/share?about=$thing->id", 'class' => 'button', 'data-does' => 'ask', 'aria-label' => t('Share') . ($thing->shares ? ': ' . Text::number($thing->shares) : '')], Icon::show('repeat-2'), $number($thing->shares)); }
    if ($thing->kind !== 'comment') { $parts[] = Action::button('save', $thing, ['inside' => Icon::show('bookmark')]); }
    return Html::div(['class' => 'doings', 'data-doings' => $thing->id], $parts);
};
