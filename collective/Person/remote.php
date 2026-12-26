<?php
namespace Collective;

/**
 * Returns somebody who is at home elsewhere, and makes a page for this person if there is none yet. Such people cannot sign
 * in here; their name shows where they are from. $who: name, title, url
 *
 *     $eve = Person::remote('old.example', ['name' => 'Eve E.', 'title' => 'Eve', 'url' => 'https://old.example/eve']);
 *     [$eve->name, $eve->title, $eve->origin, $eve->web, $eve->rank()]  →  ['eve-e@old.example', 'Eve', 'old.example', 'https://old.example/eve', ['visitor']]
 *     Person::remote('Old.example', ['name' => 'Eve E.'])->id === $eve->id  →  true
 */
return static function (string $origin, array $who): Person {
    $origin = preg_replace('/[^a-z0-9.-]+/', '-', mb_strtolower(trim($origin))) ?: 'elsewhere';
    $short = Text::slug((string) ($who['name'] ?? $who['title'] ?? $who['id'] ?? '')) ?: 'somebody';
    $name = mb_substr($short, 0, 80) . '@' . mb_substr($origin, 0, 100);
    $person = Thing::called('person', $name);
    if ($person instanceof Person) { return $person; }
    $person = Thing::make('person', ['name' => $name, 'title' => Input::clean((string) ($who['title'] ?? $who['name'] ?? $short)), 'origin' => $origin, 'came' => $who['came'] ?? null], Person::guest());
    if (preg_match('~^https?://~i', (string) ($who['url'] ?? ''))) { $person->web = (string) $who['url']; }
    return $person->save();
};
