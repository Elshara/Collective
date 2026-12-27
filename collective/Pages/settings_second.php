<?php
namespace Collective;

return ['title' => 'Second step', 'inPerson' => true, 'about' => 'A code from the phone when signing in', 'icon' => 'shield-check', 'who' => ['member'], 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $page->trail = ['/settings' => t('Settings'), '/settings/account' => t('Account and safety')];
    $person = Person::current();
    if ($person->second) { return Html::section(['class' => 'card'], Html::p(t('Switched on: whoever signs in also needs a code from your phone.')), Html::a(t('Switch off'), ['href' => '/do/end_second', 'class' => 'button'])); }
    $secret = Second::secret();
    $network = (string) Setting::get('name');
    $address = 'otpauth://totp/' . rawurlencode("$network:$person->name") . '?secret=' . $secret . '&issuer=' . rawurlencode($network);
    return Html::join([Html::section(['class' => 'card'], Html::ol(['class' => 'steps-list'],
            Html::li(t('Install an app for such codes on your phone, for example Aegis, 2FAS, Google Authenticator or a password manager.')),
            Html::li(t('Scan this picture with the app:'), Html::div(['class' => 'code-picture'], Html::raw(Picture::code($address))), Html::details(Html::summary(t('I cannot scan it')), Html::p(t('Enter this key in the app:')), Html::p(Html::code(implode(' ', str_split($secret, 4)))), Html::p(Html::a(t('Open the app on this device'), ['href' => $address])))),
            Html::li(t('Enter the code that the app shows:')))),
        Action::form(Actions::get('begin_second'), [], ['secret' => Secret::seal($secret)])]);
}];
