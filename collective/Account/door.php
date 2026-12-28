<?php
namespace Collective;

/**
 * Shows the way in: the first question of joining, or of signing in where nobody can join without an invitation; and beside it the
 * way to the other one.
 *
 *     $html = (string) Account::door();
 *     [str_contains($html, 'action="/do/sign_up"'), str_contains($html, 'href="/sign-in"'), substr_count($html, '<form')]  →  [true, true, 1]
 *     $html = (string) Account::door('sign_in', ['go' => '/photos']);
 *     [str_contains($html, 'action="/do/sign_in"'), str_contains($html, 'href="/sign-up?go=%2Fphotos"')]  →  [true, true]
 */
return function (string $way = '', array $values = []): Html {
    if ($page = Page::current()) { $page->isDoor = true; }
    $canJoin = in_array(Setting::get('joining'), ['everyone', 'ask'], true) || ! empty($values['invitation']);
    $way = $way ?: ($canJoin ? 'sign_up' : 'sign_in');
    $go = (string) ($values['go'] ?? '');
    $more = $go === '' || $go === '/' ? '' : '?go=' . rawurlencode($go);
    $other = $way === 'sign_up' ? [t('Are you here already?'), t('Sign in'), "/sign-in$more"] : ($canJoin ? [t('Are you new here?'), t('Join'), "/sign-up$more"] : null);
    return Html::join([
        Action::form(Actions::get($way), [], $values),
        $way === 'sign_in' ? Html::p(Html::a(t('Forgot your password?'), ['href' => '/password']), ['class' => 'beside-door']) : null,
        $other ? Html::p($other[0], ' ', Html::a($other[1], ['href' => $other[2]]), ['class' => 'beside-door']) : ($way === 'sign_in' ? Html::p(Setting::get('joining') === 'invited' ? t('Whoever wants to join needs an invitation.') : t('Nobody can join at the moment.'), ['class' => 'beside-door muted']) : null),
    ]);
};
