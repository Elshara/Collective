<?php
namespace Collective;

/**
 * What members see first: the conversation, or the news with a field for posting something, stories, and the feed. "For you" is what they follow first, then
 * what goes on elsewhere; "Following" is only what they follow, in order; "New" is everything.
 *
 *     $post = make('post', ['title' => 'Slugs again'], ben()); Person::current(ada());
 *     str_contains(Home::member(new Page(Pages::get('home'), '/', [], ['tab' => 'following'])), 'Slugs again')  →  false
 *     Link::add(ada()->id, 'follows', ben()->id);
 *     str_contains(Home::member(new Page(Pages::get('home'), '/', [], ['tab' => 'following'])), 'Slugs again')  →  true
 *     Person::current(olivia());
 *     str_contains(Home::member(new Page(Pages::get('home'), '/', [], ['tab' => 'you'])), 'First steps')  →  true
 *     str_contains(Home::member(new Page(Pages::get('home'), '/', [], [])), 'Write whatever is on your mind')  →  true
 */
return function (Page $page): Html {
    $person = Person::current();
    // The conversation is the beginning; what somebody has chosen to see first stands in it until something new comes up
    $isTalk = Talk::isOn($person);
    $tab = in_array($page->query['tab'] ?? '', ['you', 'following', 'new', 'talk'], true) ? $page->query['tab'] : ($isTalk && ! isset($page->query['page']) ? 'talk' : 'you');
    if ($tab === 'talk') {
        $page->beside = [];
        $start = (string) ($person->starts ?? Setting::get('start'));
        $view = $start === '' ? null : View::at($start);
        $first = $view ? Html::join([Html::h2(Html::a((string) ($view->facts['title'] ?? t('What I see first')), ['href' => $start])), (new View(['bar' => false, 'size' => min(12, $view->size()), 'id' => 'start'] + $view->facts, $view->chosen, $view->path))->show()]) : null;
        return Talk::show(Talk::greet($person), null, '', $first);
    }
    $page->tabs = [$isTalk ? '/?tab=you' : '/' => [t('For you'), 'sparkles'], '/?tab=following' => [t('Following'), 'user-check'], '/?tab=new' => [t('Newest'), 'clock']] + ($isTalk ? [] : ['/?tab=talk' => [t('Conversation'), 'message-circle']]);
    $follows = ['any', [['person', 'followed'], ['place', 'joined'], ['id', 'followed'], ['tags', 'liked'], ['person', 'is', $person->id]]];
    $views = ['you' => ['sort' => 'chosen'], 'following' => ['sort' => 'newest', 'where' => [$follows]], 'new' => ['sort' => 'newest']];
    $view = new View($views[$tab] + ['title' => ['you' => t('For you'), 'following' => t('From those whom you follow'), 'new' => t('Newest')][$tab], 'display' => 'feed', 'loose' => true, 'size' => 15, 'bar' => false, 'empty' => $tab === 'following' ? 'You do not follow anybody yet. Look around for people and spaces that you like.' : 'There is nothing here yet. Post something!', 'start' => Html::a(t('Look around'), ['href' => '/discover', 'class' => 'button main-button'])], ['page' => $page->query['page'] ?? 1], $page->address(['page' => null]));
    $page->beside = Suggest::beside($person);
    $tabs = Page::tabs($page);
    $page->tabs = []; // they belong below the field for something new
    $stories = $view->page === 1 && isset(Kind::used()['story']) ? Find::kind('story', ['sort' => 'newest'])->ideas(60) : [];
    return Html::join([
        $view->page === 1 && $tab === 'you' ? array_map(static fn ($guide) => Guide::card($guide), array_values(Guide::open($person))) : null,
        $view->page === 1 ? Idea::composer() : null,
        $stories ? Displays::get('stories')->show(Idea::warm($stories), $view) : null,
        $tabs,
        Html::div(Pulse::listen($person, 'feed')),
        $view->show(),
    ]);
};
