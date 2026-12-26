<?php
namespace Collective;

/**
 * Shows the conversation about a thing: the comments, and a form for writing one.
 *
 *     $post = make('post'); make('comment', ['parent' => $post->id, 'text' => '<p>First</p>'], ben());
 *     $html = (string) Thing::talk($post->recount());
 *     [str_contains($html, 'One comment'), str_contains($html, '<p>First</p>'), str_contains($html, '/do/reply')]  →  [true, true, false]
 *     Person::current(ada());
 *     str_contains(Thing::talk($post), 'action="/do/reply"')  →  true
 */
return function (Thing $thing): Html {
    $person = Person::current();
    if (! $thing->word()->replies || $thing->state === 'draft') { return Html::raw(''); }
    $sort = Input::text('sort') === 'best' || $thing->kind === 'question' && Input::text('sort') === '' ? 'best' : (Input::text('sort') === 'newest' ? 'newest' : 'oldest');
    $view = new View(['kinds' => ['comment'], 'root' => $thing->id, 'answers' => true, 'sort' => $sort, 'display' => 'talk', 'size' => 100, 'bar' => false, 'id' => 'talk', 'title' => t('Comments'), 'states' => ['public', ...($person->may('approve', $thing) ? ['waiting'] : []), ...($thing->state === 'public' ? [] : ['away'])]], ['page' => Input::number('page', 1)], $thing->url());
    $mayAnswer = Action::fits(Actions::get('reply'), $thing, $person);
    return Html::section(['class' => 'card', 'id' => 'talk', 'aria-labelledby' => 'talk-title'],
        Html::div(['class' => 'row'], Html::h2($thing->replies ? Text::count($thing->replies, 'One comment', '{n} comments') : t('Comments'), ['id' => 'talk-title', 'class' => 'grow']),
            $thing->replies > 2 ? array_map(static fn ($id, $title) => Html::a($title, ['href' => $thing->url() . "?sort=$id#talk", 'class' => 'small', 'aria-current' => $id === $sort ? 'true' : null, 'rel' => 'nofollow']), ['oldest', 'newest', 'best'], [t('In order'), t('Newest first'), t('Best first')]) : null),
        Html::div(['id' => "talk-$thing->id", 'data-talk' => $thing->id], $view->contents()),
        $mayAnswer ? Action::form(Actions::get('reply'), [$thing], [], [], ['class' => 'reply-form', 'puts' => "#talk-$thing->id", 'avatar' => $person, 'id' => "reply-$thing->id"])
            : ($thing->locked ? Html::p(['class' => 'muted'], Icon::show('lock'), ' ', t('This conversation is closed.')) : ($person->id ? Html::p(t('You cannot comment here.'), ['class' => 'muted']) : Html::p(Html::a(t('Sign in to join the conversation'), ['href' => '/sign-in?go=' . rawurlencode($thing->url() . '#talk'), 'class' => 'button'])))));
};
