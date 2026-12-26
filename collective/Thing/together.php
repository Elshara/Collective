<?php
namespace Collective;

/**
 * Makes the button with which somebody follows a person, or joins a space and leaves it again.
 *
 *     Person::current(ada());
 *     Thing::together(ada())->isEmpty()  →  true
 *     $space = make('space', ['title' => 'Gardeners', 'joining' => 'ask'], ben());
 *     str_contains(Thing::together($space), 'Ask to join')  →  true
 *     $space->admit(ada());
 *     str_contains(Thing::together($space), 'Leave')  →  true
 */
return function (Thing $thing): Html {
    $button = static function () use ($thing): ?Html {
        $person = Person::current();
        if ($thing->id === $person->id || ! $thing->id) { return null; }
        if (! $person->id) { return Html::a($thing->kind === 'space' ? t('Join') : t('Follow'), ['href' => '/do/' . ($thing->kind === 'space' ? 'join' : 'follow') . "?about=$thing->id", 'class' => 'button small-button', 'rel' => 'nofollow']); }
        if ($thing instanceof Space) {
            $role = $thing->roleOf($person);
            if ($role !== null) { return $thing->person === $person->id ? Html::a(t('Manage'), ['href' => $thing->url() . '/manage', 'class' => 'button small-button']) : Html::a(t('Leave'), ['href' => "/do/leave?about=$thing->id", 'class' => 'button small-button', 'data-does' => 'ask']); }
            if (Link::exists($person->id, 'asks', $thing->id)) { return Html::span(t('You have asked to join'), ['class' => 'badge']); }
            if (! Action::fits(Actions::get('join'), $thing, $person)) { return null; }
            $title = ['ask' => t('Ask to join'), 'pay' => t('Join for {price}', ['price' => is_array($thing->price) ? Money::text($thing->price['amount'], $thing->price['currency']) : ''])][$thing->joining] ?? t('Join');
            return $thing->joining === 'open' ? Action::button('join', $thing, ['inside' => $title, 'class' => 'main-button small-button', 'now' => true]) : Html::a($title, ['href' => "/do/join?about=$thing->id", 'class' => 'button main-button small-button', 'data-does' => 'ask']);
        }
        if (! Action::fits(Actions::get('follow'), $thing, $person)) { return null; }
        $follows = Link::exists($person->id, 'follows', $thing->id);
        return Action::button('follow', $thing, ['inside' => $follows ? (Link::exists($thing->id, 'follows', $person->id) ? t('Friends') : t('Following')) : (Link::exists($thing->id, 'follows', $person->id) ? t('Follow back') : t('Follow')), 'label' => $follows ? t('Following {name}. Stop following', ['name' => $thing->title]) : t('Follow {name}', ['name' => $thing->title]), 'class' => ($follows ? '' : 'main-button ') . 'small-button']);
    };
    $inside = $button();
    return $inside ? Html::span(['class' => 'together', 'data-together' => $thing->id], $inside) : Html::raw('');
};
