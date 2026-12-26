<?php
namespace Collective;

/**
 * Makes the button with which somebody follows a person, or joins a space and leaves it again.
 *
 *     Person::current(ada());
 *     Idea::together(ada())->isEmpty()  →  true
 *     $space = make('space', ['title' => 'Gardeners', 'joining' => 'ask'], ben());
 *     str_contains(Idea::together($space), 'Ask to join')  →  true
 *     $space->admit(ada());
 *     str_contains(Idea::together($space), 'Leave')  →  true
 */
return function (Idea $idea): Html {
    $button = static function () use ($idea): ?Html {
        $person = Person::current();
        if ($idea->id === $person->id || ! $idea->id) { return null; }
        if (! $person->id) {
            $action = Actions::get($idea->kind === 'space' ? 'join' : 'follow');
            $title = $idea->kind === 'space' ? t('Join “{space}”', ['space' => $idea->title]) : t('Follow {name}', ['name' => $idea->title]);
            return Action::begins($action, $idea) && ! ($idea->kind === 'space' && $idea->joining !== 'open') ? Action::button($action, $idea, ['inside' => $idea->kind === 'space' ? t('Join') : t('Follow'), 'label' => $title, 'class' => 'small-button', 'now' => true])
                : Html::a($idea->kind === 'space' ? t('Join') : t('Follow'), ['href' => "/do/$action->name?about=$idea->id", 'aria-label' => $title, 'class' => 'button small-button', 'rel' => 'nofollow']);
        }
        if ($idea instanceof Space) {
            $role = $idea->roleOf($person);
            if ($role !== null) { return $idea->person === $person->id ? Html::a(t('Manage'), ['href' => $idea->url() . '/manage', 'class' => 'button small-button', 'aria-label' => t('Manage {place}', ['place' => $idea->title])]) : Html::a(t('Leave'), ['href' => "/do/leave?about=$idea->id", 'class' => 'button small-button', 'data-does' => 'ask', 'aria-label' => $idea->label(t('Leave'))]); }
            if (Link::exists($person->id, 'asks', $idea->id)) { return Html::span(t('You have asked to join'), ['class' => 'badge']); }
            if (! Action::fits(Actions::get('join'), $idea, $person)) { return null; }
            $title = ['ask' => t('Ask to join'), 'pay' => t('Join for {price}', ['price' => is_array($idea->price) ? Money::text($idea->price['amount'], $idea->price['currency']) : ''])][$idea->joining] ?? t('Join');
            return $idea->joining === 'open' ? Action::button('join', $idea, ['inside' => $title, 'class' => 'main-button small-button', 'now' => true]) : Html::a($title, ['href' => "/do/join?about=$idea->id", 'class' => 'button main-button small-button', 'data-does' => 'ask', 'aria-label' => $idea->label($title)]);
        }
        if (! Action::fits(Actions::get('follow'), $idea, $person)) { return null; }
        $follows = Link::exists($person->id, 'follows', $idea->id);
        return Action::button('follow', $idea, ['inside' => $follows ? (Link::exists($idea->id, 'follows', $person->id) ? t('Friends') : t('Following')) : (Link::exists($idea->id, 'follows', $person->id) ? t('Follow back') : t('Follow')), 'label' => $follows ? t('Following {name}. Stop following', ['name' => $idea->title]) : t('Follow {name}', ['name' => $idea->title]), 'class' => ($follows ? '' : 'main-button ') . 'small-button']);
    };
    $inside = $button();
    return $inside ? Html::span(['class' => 'together', 'data-together' => $idea->id], $inside) : Html::raw('');
};
