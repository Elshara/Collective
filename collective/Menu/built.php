<?php
namespace Collective;

/**
 * Returns what a network consists of and somebody may change, as entries for the menu: the network itself, the profiles, each format, and
 * the pages and lists that have been built. What the page is about comes first; whatever has not been decided yet says so.
 *
 *     Setting::set('privacy', null); Kind::blank(); Kind::take(Kinds::get('event'), olivia()); Person::current(olivia()); $page = new Page(Pages::get('manage'), '/manage', [], ['of' => '/']);
 *     array_column(Menu::built($page), 'title')  →  ['The network', 'Profiles', 'Events']
 *     Menu::built($page)[0]['says']  →  '3 questions are open'
 *     make('page', ['title' => 'Who we are'], olivia());
 *     end(Menu::built($page))['title']  →  'Who we are'
 *     Person::current(ada());
 *     Menu::built($page)  →  []
 */
return function (Page $page): array {
    $person = Person::current();
    $entries = [];
    $open = array_column(Network::open($person), null, 'address');
    $says = static fn (string $address, string $usual) => isset($open[$address]) ? Text::count($open[$address]['count'], 'one question is open', '{n} questions are open') : $usual;
    if ($person->may('shape_network')) { $entries[] = ['title' => t('The network'), 'address' => '/do/shape_network', 'icon' => 'home', 'says' => $says('/do/shape_network', Text::excerpt(htmlspecialchars((string) Setting::get('description')), 70)), 'asks' => true]; }
    if ($person->may('shape')) {
        $entries[] = ['title' => t('Profiles'), 'address' => '/do/shape?kind=person', 'icon' => 'user', 'says' => $says('/do/shape?kind=person', t('what people say about themselves')), 'asks' => true];
        $here = Menu::of($page) === '' ? null : Page::find(rawurldecode((string) parse_url(Menu::of($page), PHP_URL_PATH)));
        $first = $here?->word->name === 'kind' ? (string) $here->rest[0] : (string) $here?->idea?->kind;
        $kinds = Kind::offered();
        foreach ((isset($kinds[$first]) ? [$first => $kinds[$first]] : []) + $kinds as $name => $kind) { $entries[] = ['title' => $kind->called('Section'), 'address' => "/do/shape?kind=$name", 'icon' => $kind->icon, 'says' => Kind::about($kind), 'asks' => true]; }
    }
    $first = Home::first(Person::guest()); // what everybody sees first
    $about = static fn (Idea $built) => $built->state === 'draft' ? t('not published yet') : ($first instanceof Idea && $first->id === $built->id ? t('the first page') : $built->word()->called('One'));
    foreach (['page', 'view'] as $kind) {
        foreach ($person->may('publish', $kind) ? Find::kind($kind, ['sort' => 'title', 'states' => ['public', 'draft']], $person)->ideas(40) : [] as $built) { if ($person->may('edit', $built) && ! ($kind === 'view' && $built->place && Idea::get($built->place)?->kind === 'page')) { $entries[] = ['title' => $built->headline(60), 'address' => $kind === 'page' ? '/manage?only=1&of=' . rawurlencode($built->url()) : "/do/edit?about=$built->id", 'icon' => Kinds::get($kind)->icon, 'says' => $about($built), 'asks' => true]; } }
    }
    return $entries;
};
