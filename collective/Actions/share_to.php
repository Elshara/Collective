<?php
namespace Collective;

/** Takes people to another network whose address depends on where their account is. What they type is remembered for the next time. */
return ['title' => 'Share there', 'button' => 'Go on', 'icon' => 'share-2', 'inner' => true, 'on' => 'thing', 'kinds' => '*', 'who' => ['visitor', 'member'], 'states' => ['public'], 'silent' => true, 'takes' => ['outlet'],
    'fields' => ['server' => ['type' => 'line', 'title' => 'On which server is your account?', 'required' => true, 'help' => 'The part after the second @ in your name']],
    'fits' => static fn (Thing $thing, Person $person): bool => $thing->audience === 'everyone',
    'before' => static fn (array $things, array $values): array => ['server' => Person::current()->servers[$values['outlet'] ?? ''] ?? ''],
    'do' => static function (Thing $thing, array $values, Person $person, Outcome $outcome): void {
        $outlet = Outlets::find((string) ($values['outlet'] ?? ''));
        $server = Outlet::server((string) $values['server']);
        if ($server === '') { throw new Problem(t('This is not the address of a server. It looks like this: {example}', ['example' => (string) ($outlet?->asks ?: 'mastodon.social')]), 'server'); }
        $address = $outlet ? Outlet::address($outlet, $thing, $server) : '';
        if ($address === '') { throw new Problem(t('This page does not exist.'), '', 404); }
        if ($person->id) { $person->keep('servers', [$outlet->name => $server] + (array) $person->servers); }
        $outcome->go = $address;
        $outcome->message = '';
    }];
