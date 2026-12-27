<?php
namespace Collective;

/**
 * Starts a new network: its name, the account of the owner, and the pages that every network needs.
 *
 *     clear(); foreach (['idea', 'account'] as $table) { Db::exec("DELETE FROM {{$table}}"); } Idea::forget();
 *     $owner = Network::found(['name' => 'Gardeners', 'owner' => 'Olivia Owner', 'email' => 'olivia@example.com', 'password' => 'violets and roses', 'time_zone' => 'Europe/Rome', 'language' => 'de', 'look' => 'berry', 'formats' => 'all']);
 *     [$owner->name, Setting::get('owner'), Setting::get('name'), Setting::get('language'), in_array('owner', $owner->rank(), true)]  →  ['oliviaowner', 'oliviaowner', 'Gardeners', 'de', true]
 *     [Setting::get('time_zone'), Look::of()['accent'] === Looks::get('berry')->accent]  →  ['Europe/Rome', true]
 *     array_values(array_map(fn ($page) => $page->name, Find::kind('page', ['sort' => 'oldest'], Person::guest())->ideas(9)))  →  ['about', 'guidelines', 'privacy']
 *     isset(Kind::used()['photo'])  →  true
 *
 * Without "formats", it is a blank slate: whoever builds it decides what it consists of.
 *
 *     clear(); foreach (['idea', 'account'] as $table) { Db::exec("DELETE FROM {{$table}}"); } Idea::forget();
 *     Network::found(['name' => 'Gardeners', 'owner' => 'Olivia Owner', 'email' => 'olivia@example.com', 'password' => 'violets and roses']);
 *     [Kind::used(), array_values(array_map(fn ($page) => $page->name, Find::kind('page', [], Person::guest())->ideas(9)))]  →  [[], ['privacy']]
 */
return function (array $input): Person {
    Setting::set('edition', 'new');
    // Set up from the branch on which the program is developed: this is a network for trying things out, and keeps up with it
    if (! in_array(substr((string) strrchr(Fetch::origin(NF_APP_BASE)[0], '@'), 1), ['', 'main'], true)) { Setting::set('updates', 'soon'); }
    Setting::set('name', Input::clean((string) $input['name']));
    if (! empty($input['description'])) { Setting::set('description', Input::clean((string) $input['description'])); }
    foreach (['time_zone', 'language'] as $name) { if (! empty($input[$name])) { Setting::set($name, (string) $input[$name]); } }
    if (! in_array($input['look'] ?? '', ['', Setting::get('look')['theme'] ?? 'garden'], true)) { Setting::set('look', ['theme' => (string) $input['look']]); }
    $owner = Account::make(['title' => (string) $input['owner'], 'email' => (string) $input['email'], 'password' => (string) $input['password']]);
    Db::update('account', ['verified' => 1], ['screen_name' => $owner->name]);
    Setting::set('owner', $owner->name);
    // A blank slate: whoever builds the network decides what it consists of
    if (($input['formats'] ?? 'none') !== 'all') { Kind::blank(); }
    Person::forgetRoles();
    $before = Text::language();
    Text::language((string) Setting::get('language'));
    $name = (string) Setting::get('name');
    foreach ([
        ['about', t('About us'), '<p>' . t('{network} is a place where people meet, show what they do and help each other.', ['network' => htmlspecialchars($name)]) . '</p><p>' . t('The owner of the network can change this text.') . '</p>'],
        ['guidelines', t('How we treat each other'), '<ul><li>' . implode('</li><li>', [t('Be kind. There is a person behind every name.'), t('No hatred, no threats, no insults.'), t('Post only what belongs to you, or what you may use.'), t('No advertising that nobody has asked for.'), t('If something is wrong, report it. Somebody will look at it.')]) . '</li></ul>'],
        ['privacy', t('Privacy'), '<p>' . t('This network runs on its own server. It keeps what you enter: your name, your e-mail address, what you post, and when you were here. It does not sell anything of it, and it does not load anything from advertisers.') . '</p><p>' . t('You can take all your data with you, and delete your account with everything in it, under “Settings”.') . '</p><p>' . t('What is posted for everyone can be seen by everyone on the internet, and people in other networks can get copies.') . '</p><p>' . t('The owner of the network should add who is responsible and how to reach them.') . '</p>'],
    ] as [$address, $title, $text]) {
        // What the program knows about data has to be said; everything else is up to those who build the network
        if (($input['formats'] ?? 'none') !== 'all' && $address !== 'privacy') { continue; }
        Idea::make('page', ['name' => $address, 'title' => $title, 'text' => $text, 'foot' => true, 'audience' => 'everyone', 'state' => 'public'], $owner)->save();
    }
    Text::language($before);
    return $owner;
};
