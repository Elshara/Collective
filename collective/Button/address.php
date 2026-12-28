<?php
namespace Collective;

/**
 * Returns where a button leads the current person: to what it opens, or to the first question about what it adds. Nowhere (null) if there
 * is nothing, or nothing that this person may see or add: nobody ever meets a door that is closed to them.
 *
 *     $rules = make('page', ['title' => 'Our rules', 'audience' => 'members'], olivia()); $page = make('page', [], olivia());
 *     $leads = static function (array $values, Person $person) use ($page) { Person::current($person); return Button::address(Idea::make('action', ['title' => 'Go', 'place' => $page->id] + $values, olivia()), $page); };
 *     [$leads(['does' => 'open', 'opens' => "idea:$rules->id"], ada()) === $rules->url(), $leads(['does' => 'open', 'opens' => "idea:$rules->id"], Person::guest())]  →  [true, null]
 *     [$leads(['does' => 'open', 'opens' => 'one', 'with' => $rules->id], ada()) === $rules->url(), $leads(['does' => 'open', 'opens' => 'one', 'with' => 999999], ada())]  →  [true, null]
 *     [$leads(['does' => 'open', 'opens' => 'kind:post'], ada()), $leads(['does' => 'open', 'opens' => 'page:messages'], ada()), $leads(['does' => 'open', 'opens' => 'page:messages'], Person::guest())]  →  ['/posts', '/messages', null]
 *     [$leads(['does' => 'open', 'opens' => 'page:me?tab=saved'], ada()), $leads(['does' => 'open', 'opens' => 'page:me?tab=other'], ada())]  →  ['/me?tab=saved', null]
 *     [$leads(['does' => 'open', 'opens' => 'do:invite_friends'], ada()), $leads(['does' => 'open', 'opens' => 'do:invite_friends'], Person::guest()), $leads(['does' => 'open', 'opens' => 'do:delete_account'], ada())]  →  ['/do/invite_friends', null, null]
 *     [$leads(['does' => 'open', 'opens' => 'page:sign_up'], ada()), $leads(['does' => 'open', 'opens' => 'page:sign_up'], Person::guest()), $leads(['does' => 'open', 'opens' => 'own'], ada())]  →  [null, '/sign-up', '/@ada']
 *     $leads(['does' => 'open', 'opens' => 'elsewhere', 'to' => 'https://example.org/roses'], Person::guest())  →  'https://example.org/roses'
 *     [$leads(['does' => 'add', 'adds' => 'post'], ada()), $leads(['does' => 'add', 'adds' => 'post'], Person::guest())]  →  ['/do/publish?kind=post', null]
 *
 * What is added goes into what the button stands on, if there is room for it.
 *
 *     $album = make('album', ['title' => 'Summer'], ada()); $add = Idea::make('action', ['title' => 'More', 'does' => 'add', 'adds' => 'photo'], olivia()); Person::current(ada());
 *     Button::address($add, $album) === "/do/publish?kind=photo&place=$album->id"  →  true
 */
return function (Idea $button, ?Idea $on = null): ?string {
    $person = Person::current();
    if ($button->does === 'add') {
        $kind = Kinds::find((string) $button->adds);
        if (! $kind || ! Kind::isOn($kind)) { return null; }
        $place = $on && $on->id && ! $on instanceof Person && $on->takes($kind->name) ? $on : null;
        $may = $person->id ? $person->may('publish', Idea::make($kind->name, ['place' => (int) $place?->id], $person)) && (! $place || $person->may('fill', $place)) : Action::begins(Actions::get('publish'), $kind->name);
        return $may ? '/do/publish?' . http_build_query(array_filter(['kind' => $kind->name, 'place' => $place?->id])) : null;
    }
    if ($button->does !== 'open') { return null; }
    [$sort, $name] = explode(':', (string) $button->opens, 2) + ['', ''];
    [$name, $query] = explode('?', $name, 2) + ['', ''];
    $page = $sort === 'page' ? Pages::find($name) : null;
    $address = (string) match ($sort) {
        'idea' => Idea::get((int) $name)?->leads(),
        'one' => Idea::get((int) $button->with)?->leads(),
        'kind' => ($kind = Kinds::find($name)) ? "/$kind->address" : '',
        'page' => $page?->door && ($query === '' || isset($page->doors[$query])) ? Page::at($name) . ($query === '' ? '' : "?$query") : '',
        'do' => $person->id && Actions::find($name)?->door && $person->may($name) ? "/do/$name" : '',
        'own' => $person->id ? $person->url() : '',
        'elsewhere' => (string) $button->to,
        default => '',
    };
    // Whoever is here already neither joins nor signs in
    if ($address === '' || $page && in_array($name, ['sign_up', 'sign_in'], true) && ($person->id || $name === 'sign_up' && ! in_array(Setting::get('joining'), ['everyone', 'ask'], true))) { return null; }
    if (str_starts_with($address, Request::origin() . '/')) { $address = substr($address, strlen(Request::origin())); }
    return $address[0] !== '/' || Page::opens($address) ? $address : null;
};
