<?php
namespace Collective;

/**
 * Does what a network has to catch up on after a new version has come, each thing once. Returns the names of what has been done now.
 *
 *     $owner = olivia(); Setting::set('owner', $owner->name); \Collective_Settings::set('code.renewed', null);
 *     $page = make('page', ['name' => 'guidelines', 'title' => 'How we treat each other'], $owner);
 *     [isset(Kind::used()['poll']), Network::renew(), isset(Kind::used()['poll']), Idea::get($page->id)->state]  →  [true, ['bare', 'blank', 'foot', 'shown', 'tree'], false, 'deleted']
 *     Network::renew()  →  []
 *
 * What somebody has made or changed stays as it is.
 *
 *     \Collective_Settings::set('code.renewed', null); Setting::set('kinds', null);
 *     make('poll', [], ada()); $page = make('page', ['name' => 'about', 'title' => 'About us', 'edited' => time()], $owner);
 *     [Network::renew(), isset(Kind::used()['poll']), Idea::get($page->id)->state]  →  [['bare', 'blank', 'foot', 'shown', 'tree'], true, 'public']
 *
 * Who can see something says each thing for itself, unless the owner has said it for the whole network. The pages of people are closed first.
 *
 *     $renew = static function (?string $privacy) { \Collective_Settings::set('code.renewed', null); Setting::set('privacy', $privacy); $ada = ada()->set(['audience' => 'everyone']); $ada->save(); Network::renew(); return Idea::get($ada->id)->audience; };
 *     [$renew('everyone'), $renew(null)]  →  ['everyone', 'members']
 *
 * What somebody has built with the menus finds them where they stand now.
 *
 *     $toolbar = make('toolbar', ['title' => 'Often', 'stands' => 'top', 'entries' => [['what' => 'menu:edit', 'title' => 'Change it'], ['what' => '-'], ['what' => 'page:search'], ['what' => 'menu:settings/all'], ['what' => 'menu:settings/page/network']]], ada());
 *     \Collective_Settings::set('code.renewed', null); Network::renew(); Idea::forget();
 *     Idea::get($toolbar->id)->entries  →  [['what' => 'menu:local/edit', 'title' => 'Change it'], ['what' => '-'], ['what' => 'page:search'], ['what' => 'menu:settings/network']]
 */
return function (): array {
    $done = array_filter(explode(',', (string) \Collective_Settings::get('code.renewed')));
    $owner = Person::of((string) Setting::get('owner'));
    $new = [];
    foreach ($owner ? Renewals::all() : [] as $name => $renewal) {
        if (in_array($name, $done, true)) { continue; }
        // Whatever happens, it is not tried again with every visit
        \Collective_Settings::set('code.renewed', implode(',', [...$done, ...$new, $name]));
        $new[] = $name;
        try { $renewal->do($owner); } catch (\Throwable $error) { Errors::log($error); }
    }
    return $new;
};
