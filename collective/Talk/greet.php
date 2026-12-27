<?php
namespace Collective;

/**
 * Says hello, and names what could come next: a draft that is waiting, what is new. In a network that is still empty, whoever builds it is
 * asked one question after the other: what the network is, what can be added to it, and the first of these.
 *
 *     Kind::blank(); Person::current(ada());
 *     str_contains(Talk::greet(ada()), 'is still being built')  →  true
 *     Person::current(olivia());
 *     str_contains(Talk::greet(olivia()), 'action="/do/shape_network"')  →  true
 *     Setting::set('description', 'gardens'); Setting::set('privacy', 'everyone'); Setting::set('joining', 'everyone');
 *     str_contains(Talk::greet(olivia()), 'action="/do/shape"')  →  true
 *     Kind::take(Kinds::get('event'), olivia()); Person::current(ada()); Talk::begin(Kinds::get('event'), 'Picnic');
 *     $html = (string) Talk::greet(ada());
 *     [str_contains($html, 'Ada'), str_contains($html, 'Go on with “Picnic”')]  →  [true, true]
 */
return function (Person $person): Html {
    $network = (string) Setting::get('name');
    if (! Kind::used()) {
        if (! $person->may('shape')) { return Talk::said(t('Hello {name}. {network} is still being built. Come back soon, or say who you are meanwhile.', ['name' => $person->title, 'network' => $network])); }
        $wizard = $person->may('shape_network') ? Wizard::of(Actions::get('shape_network'), [], ['here' => '/']) : null;
        $isFirst = $wizard && $wizard->next() !== '';
        if (! $isFirst) { $wizard = Wizard::of(Actions::get('shape'), [], ($begun = Wizard::waiting($person, 'shape')) ? ['walk' => $begun[0]['code']] : []); }
        return Talk::said(Html::join([Html::p($isFirst ? t('Hello {name}. {network} is empty, and everything in it will be made by you: one value after the other, and each is saved before the next one comes.', ['name' => $person->title, 'network' => $network])
            : t('Hello {name}. Nothing can be added to {network} yet. What shall it be?', ['name' => $person->title, 'network' => $network])), $wizard->show()]));
    }
    $ways = [];
    foreach (Find::kind(array_keys(Kind::used()), ['person' => $person->id, 'states' => ['draft'], 'sort' => 'active'], $person)->ideas(2) as $draft) { $ways[] = ['title' => t('Go on with “{title}”', ['title' => $draft->headline(50)]), 'icon' => $draft->word()->icon, 'says' => $draft->word()->called('One'), 'address' => "/say?draft=$draft->id"]; }
    foreach (array_slice(Wizard::waiting($person), 0, 2) as $begun) { $ways[] = ['title' => t('Go on with “{title}”', ['title' => $begun['title']]), 'icon' => Actions::get($begun['action'])->icon, 'says' => t('what you have said so far is kept'), 'address' => "/do/$begun[action]?walk=$begun[code]", 'asks' => true]; }
    if ($person->may('shape_network') && ($open = count(array_filter(Actions::get('shape_network')->open([], []), static fn ($isSet) => ! $isSet)))) { $ways[] = ['title' => t('This network'), 'icon' => 'home', 'says' => Text::count($open, 'one question is open', '{n} questions are open'), 'address' => '/do/shape_network', 'asks' => true]; }
    if ($news = Notice::count($person)) { $ways[] = ['title' => t('What has happened'), 'icon' => 'bell', 'says' => Text::count($news, 'one new notice', '{n} new notices'), 'address' => '/notices']; }
    if ($todo = count(Find::kind(array_keys(Kind::used() + ['step' => 1]), $person->todo(), $person)->ids(50))) { $ways[] = ['title' => t('What is to be done'), 'icon' => 'list-checks', 'says' => Text::count($todo, 'one thing', '{n} things'), 'address' => '/me?tab=todo']; }
    $ways[] = ['title' => t('What is new'), 'icon' => 'sparkles', 'address' => '/?tab=new'];
    $ways[] = ['title' => t('What can I do here?'), 'icon' => 'help-circle', 'address' => '/say?words=help'];
    return Talk::said(Html::join([Html::p(t('Hello {name}. Write whatever is on your mind: a thought, a question, a date, a link, or what you want to see. I tell you what can be made of it.', ['name' => $person->title])), Talk::ways(array_slice($ways, 0, 6))]));
};
