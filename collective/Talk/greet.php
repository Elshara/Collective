<?php
namespace Collective;

/**
 * Says hello, and names what could come next: a draft that is waiting, what is new, the first steps of a new network.
 *
 *     Person::current(ada()); Talk::begin(Kinds::get('event'), 'Picnic');
 *     $html = (string) Talk::greet(ada());
 *     [str_contains($html, 'Ada'), str_contains($html, 'Go on with “Picnic”')]  →  [true, true]
 *     str_contains(Talk::greet(olivia()), 'Choose how it looks')  →  true
 */
return function (Person $person): Html {
    // A blank slate: the first post is the network itself
    if (! Kind::used()) {
        if (! $person->may('shape')) { return Talk::said(t('Hello {name}. {network} is still being built. Come back soon, or say who you are meanwhile.', ['name' => $person->title, 'network' => (string) Setting::get('name')])); }
        return Talk::said(Html::join([Html::p(t('Hello {name}. {network} is a blank slate, and everything in it will be made by you. The first thing is the network itself: say in four sentences what it is. After that, write anything, and say what it shall become.', ['name' => $person->title, 'network' => (string) Setting::get('name')])), Talk::ways([
            ['title' => (string) Setting::get('name'), 'icon' => 'home', 'says' => t('what this network is, and for whom'), 'address' => '/do/shape_network', 'asks' => true],
            ['title' => t('You'), 'icon' => 'user', 'says' => t('who you are here'), 'address' => '/do/shape_me', 'asks' => true],
            ['title' => t('Profiles'), 'icon' => 'users', 'says' => t('what people say about themselves'), 'address' => '/do/shape?kind=person', 'asks' => true],
            ['title' => t('Something of my own'), 'icon' => 'shapes', 'says' => t('the first format that people can use'), 'address' => '/do/shape', 'asks' => true],
            ['title' => t('Something ready-made'), 'icon' => 'package', 'says' => t('posts, photos, events and many more lie on the shelf'), 'address' => '/add', 'asks' => true]])]));
    }
    $ways = [];
    foreach (Find::kind(array_keys(Kind::used()), ['person' => $person->id, 'states' => ['draft'], 'sort' => 'active'], $person)->ideas(2) as $draft) { $ways[] = ['title' => t('Go on with “{title}”', ['title' => $draft->headline(50)]), 'icon' => $draft->word()->icon, 'says' => $draft->word()->called('One'), 'address' => "/say?draft=$draft->id"]; }
    if ($news = Notice::count($person)) { $ways[] = ['title' => t('What has happened'), 'icon' => 'bell', 'says' => Text::count($news, 'one new notice', '{n} new notices'), 'address' => '/notices']; }
    if ($todo = count(Find::kind(array_keys(Kind::used() + ['step' => 1]), $person->todo(), $person)->ids(50))) { $ways[] = ['title' => t('What is to be done'), 'icon' => 'list-checks', 'says' => Text::count($todo, 'one thing', '{n} things'), 'address' => '/me?tab=todo']; }
    foreach (Guide::open($person) as $guide) { foreach (array_slice(array_filter(Guide::steps($guide), static fn ($step) => ! $step['isDone'] && ! str_contains((string) $step['address'], '/do/publish')), 0, 2) as $step) { $ways[] = ['title' => $step['title'], 'icon' => $step['icon'] ?? 'sprout', 'says' => t('a first step'), 'address' => $step['address'], 'goes' => true]; } }
    $ways[] = ['title' => t('What is new'), 'icon' => 'sparkles', 'address' => '/?tab=new'];
    $ways[] = ['title' => t('What can I do here?'), 'icon' => 'help-circle', 'address' => '/say?words=help'];
    return Talk::said(Html::join([Html::p(t('Hello {name}. Write whatever is on your mind: a thought, a question, a date, a link, or what you want to see. I tell you what can be made of it.', ['name' => $person->title])), Talk::ways(array_slice($ways, 0, 6))]));
};
