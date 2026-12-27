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
    $ways = [];
    foreach (Find::kind(array_keys(Kind::used()), ['person' => $person->id, 'states' => ['draft'], 'sort' => 'active'], $person)->ideas(2) as $draft) { $ways[] = ['title' => t('Go on with “{title}”', ['title' => $draft->headline(50)]), 'icon' => $draft->word()->icon, 'says' => $draft->word()->called('One'), 'address' => "/say?draft=$draft->id"]; }
    if ($news = Notice::count($person)) { $ways[] = ['title' => t('What has happened'), 'icon' => 'bell', 'says' => Text::count($news, 'one new notice', '{n} new notices'), 'address' => '/notices']; }
    if ($todo = count(Find::kind(array_keys(Kind::used() + ['step' => 1]), $person->todo(), $person)->ids(50))) { $ways[] = ['title' => t('What is to be done'), 'icon' => 'list-checks', 'says' => Text::count($todo, 'one thing', '{n} things'), 'address' => '/me?tab=todo']; }
    foreach (Guide::open($person) as $guide) { foreach (array_slice(array_filter(Guide::steps($guide), static fn ($step) => ! $step['isDone'] && ! str_contains((string) $step['address'], '/do/publish')), 0, 2) as $step) { $ways[] = ['title' => $step['title'], 'icon' => $step['icon'] ?? 'sprout', 'says' => t('a first step'), 'address' => $step['address'], 'goes' => true]; } }
    $ways[] = ['title' => t('What is new'), 'icon' => 'sparkles', 'address' => '/?tab=new'];
    $ways[] = ['title' => t('What can I do here?'), 'icon' => 'help-circle', 'address' => '/say?words=help'];
    return Talk::said(Html::join([Html::p(t('Hello {name}. Write whatever is on your mind: a thought, a question, a date, a link, or what you want to see. I tell you what can be made of it.', ['name' => $person->title])), Talk::ways(array_slice($ways, 0, 6))]));
};
