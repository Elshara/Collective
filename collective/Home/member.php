<?php
namespace Collective;

/**
 * What members see first, where no page has been built: the list that they or the network have chosen, or a blank page. "For you", "Following"
 * and "Newest" are lists that have an address, such as /?tab=following, for whoever wants to begin with one of them.
 *
 *     $post = make('post', ['title' => 'Slugs again'], ben()); Person::current(ada());
 *     $see = static fn (string $tab = '') => str_contains(Home::member(new Page(Pages::get('home'), '/', [], array_filter(['tab' => $tab]))), 'Slugs again');
 *     [$see(), $see('following'), $see('new')]  →  [false, false, true]
 *     Link::add(ada()->id, 'follows', ben()->id);
 *     $see('following')  →  true
 *     ada()->starts = '/posts';
 *     $see()  →  true
 */
return function (Page $page, ?View $first = null): Html {
    $person = Person::current();
    $tab = in_array($page->query['tab'] ?? '', ['you', 'following', 'new'], true) ? $page->query['tab'] : '';
    if ($tab === '') {
        $first ??= ($view = Home::first($person)) instanceof View ? $view : null;
        return $first ? Html::join([Html::h1($first->facts['title'] ?? (string) Setting::get('name')), (new View(['bar' => false, 'size' => min(24, $first->size()), 'id' => 'start'] + $first->facts, $first->chosen + ['page' => $page->query['page'] ?? 1], '/'))->show()]) : Home::blank();
    }
    $follows = ['any', [['person', 'followed'], ['place', 'joined'], ['id', 'followed'], ['tags', 'liked'], ['person', 'is', $person->id]]];
    $views = ['you' => ['sort' => 'chosen'], 'following' => ['sort' => 'newest', 'where' => [$follows]], 'new' => ['sort' => 'newest']];
    $page->title = ['you' => t('For you'), 'following' => t('From those whom you follow'), 'new' => t('Newest')][$tab];
    $page->views = ['/?tab=you' => [t('For you'), 'sparkles'], '/?tab=following' => [t('Following'), 'user-check'], '/?tab=new' => [t('Newest'), 'clock']];
    $page->beside = Suggest::beside($person);
    $view = new View($views[$tab] + ['title' => $page->title, 'heading' => true, 'display' => 'feed', 'loose' => true, 'size' => 15, 'bar' => false, 'empty' => $tab === 'following' ? 'You do not follow anybody yet.' : 'There is nothing here yet.'], ['page' => $page->query['page'] ?? 1], $page->address(['page' => null]));
    return Html::join([Html::div(Pulse::listen($person, 'feed')), $view->show()]);
};
