<?php
namespace Collective;

return ['title' => 'Account and safety', 'inPerson' => true, 'about' => 'E-mail address, password, second step, browsers, leaving', 'menu' => 'settings/mine', 'icon' => 'key', 'who' => ['member'], 'part' => 'settings', 'group' => 'Account', 'order' => 30, 'show' => static function (Page $page): ?Html {
    $page->isIndexed = false;
    $page->trail = ['/settings' => t('Settings')];
    $person = Person::current();
    if (is_string($page->query['key'] ?? null)) {
        // The link from the letter with which an address is confirmed
        $found = Account::opened('confirm address', $page->query['key'], true);
        if ($found && $found['subject'] === $person->name) { Account::confirm($person, (string) $found['data']); Page::say(t('Thank you. Your address has been confirmed.')); }
        else { Page::say(t('This link does not work any more.'), false); }
        return $page->go('/settings/account');
    }
    $account = $person->account();
    $sessions = Db::all('SELECT id, created, last_seen, address, browser FROM {account_session} WHERE screen_name = ? AND expires > ? ORDER BY last_seen DESC LIMIT 20', [$person->name, time()]);
    $link = static fn (string $action, string $title, string $whole) => Html::a($title, ['href' => "/do/$action", 'class' => 'button small-button', 'data-does' => 'ask', 'aria-label' => $whole]);
    return Html::join([
        Html::section(['class' => 'card'], Html::h2(t('Signing in')), Html::ul(['class' => 'lines'],
            Html::li(['class' => 'line'], Icon::show('mail'), Html::div(['class' => 'grow'], Html::b(t('E-mail address')), Html::div((string) ($account['email'] ?? ''), ' · ', empty($account['verified']) ? t('not confirmed yet') : t('confirmed'), ['class' => 'muted'])), empty($account['verified']) ? Html::form(['method' => 'post', 'action' => '/do/send_confirmation'], Html::button(t('Send the link again'), ['class' => 'small-button'])) : null, $link('change_email', t('Change'), t('Change the e-mail address'))),
            Html::li(['class' => 'line'], Icon::show('key'), Html::div(['class' => 'grow'], Html::b(t('Password')), Html::div(t('Several words after each other are easy to remember and hard to guess.'), ['class' => 'muted'])), $link('change_password', t('Change'), t('Change the password'))),
            Html::li(['class' => 'line'], Icon::show('shield-check'), Html::div(['class' => 'grow'], Html::b(t('Second step')), Html::div($person->second ? t('Switched on: whoever signs in also needs a code from your phone.') : t('Whoever signs in also needs a code from your phone. Then nobody can use your account with only the password.'), ['class' => 'muted'])), $person->second ? $link('end_second', t('Switch off'), t('Switch off the second step')) : Html::a(t('Switch on'), ['href' => '/settings/second', 'class' => 'button small-button', 'aria-label' => t('Switch on the second step')])))),
        Html::section(['class' => 'card'], Html::h2(t('Where you are signed in')), Html::ul(['class' => 'lines'], array_map(static fn ($row) => Html::li(['class' => 'line'], Icon::show(preg_match('/mobile|android|iphone/i', (string) $row['browser']) ? 'smartphone' : 'monitor'), Html::div(['class' => 'grow'], Html::b(Account::browser((string) $row['browser'])), Html::div((string) $row['address'], ' · ', Time::show((int) $row['last_seen']), ['class' => 'muted']))), $sessions)),
            count($sessions) > 1 ? Html::form(['method' => 'post', 'action' => '/do/sign_out_others'], Html::button(t('Sign out everywhere else'), ['class' => 'small-button'])) : null),
        Html::section(['class' => 'card'], Html::h2(t('Your data')), Html::p(t('Everything that you have posted belongs to you. You can take it with you at any time.')), Html::div(['class' => 'buttons'], Html::a(['href' => '/export', 'class' => 'button'], Icon::show('download'), t('Take everything with me')), Html::a(t('Delete my account'), ['href' => '/do/delete_account', 'class' => 'button danger']))),
    ]);
}];
