<?php
namespace Collective;

/**
 * Starts a new network: its name, the account of the owner, and the pages that every network needs.
 *
 *     clear(); foreach (['thing', 'account'] as $table) { Db::exec("DELETE FROM {{$table}}"); } Thing::forget();
 *     $owner = Network::found(['name' => 'Gardeners', 'owner' => 'Olivia Owner', 'email' => 'olivia@example.com', 'password' => 'violets and roses', 'timezone' => 'Europe/Rome', 'locale' => 'de_DE']);
 *     [$owner->name, Setting::get('owner'), Setting::get('name'), Setting::get('language'), in_array('owner', $owner->rank(), true)]  →  ['oliviaowner', 'oliviaowner', 'Gardeners', 'de', true]
 *     array_values(array_map(fn ($page) => $page->name, Find::kind('page', ['sort' => 'oldest'], Person::guest())->things(9)))  →  ['about', 'guidelines', 'privacy']
 */
return function (array $input): Person {
    Setting::set('edition', 'new');
    Setting::set('name', Input::clean((string) $input['name']));
    if (! empty($input['description'])) { Setting::set('description', Input::clean((string) $input['description'])); }
    $zone = (string) ($input['timezone'] ?? 'UTC');
    if (in_array($zone, \DateTimeZone::listIdentifiers(), true)) { Setting::set('time_zone', $zone); }
    $language = strtr((string) ($input['locale'] ?? 'en'), '_', '-');
    $languages = (new Field('language', ['type' => 'language']))->options();
    Setting::set('language', isset($languages[$language]) ? $language : (isset($languages[strtok($language, '-')]) ? strtok($language, '-') : 'en'));
    $owner = Account::make(['title' => (string) $input['owner'], 'email' => (string) $input['email'], 'password' => (string) $input['password']]);
    Db::update('account', ['verified' => 1], ['screen_name' => $owner->name]);
    Setting::set('owner', $owner->name);
    Person::forgetRoles();
    $before = Text::language();
    Text::language((string) Setting::get('language'));
    $name = (string) Setting::get('name');
    foreach ([
        ['about', t('About us'), '<p>' . t('{network} is a place where people meet, show what they do and help each other.', ['network' => htmlspecialchars($name)]) . '</p><p>' . t('The owner of the network can change this text.') . '</p>'],
        ['guidelines', t('How we treat each other'), '<ul><li>' . implode('</li><li>', [t('Be kind. There is a person behind every name.'), t('No hatred, no threats, no insults.'), t('Post only what belongs to you, or what you may use.'), t('No advertising that nobody has asked for.'), t('If something is wrong, report it. Somebody will look at it.')]) . '</li></ul>'],
        ['privacy', t('Privacy'), '<p>' . t('This network runs on its own server. It keeps what you enter: your name, your e-mail address, what you post, and when you were here. It does not sell anything of it, and it does not load anything from advertisers.') . '</p><p>' . t('You can take all your data with you, and delete your account with everything in it, under “Settings”.') . '</p><p>' . t('What is posted for everyone can be seen by everyone on the internet, and people in other networks can get copies.') . '</p><p>' . t('The owner of the network should add who is responsible and how to reach them.') . '</p>'],
    ] as [$address, $title, $text]) { Thing::make('page', ['name' => $address, 'title' => $title, 'text' => $text, 'foot' => true, 'audience' => 'everyone', 'state' => 'public'], $owner)->save(); }
    Text::language($before);
    return $owner;
};
