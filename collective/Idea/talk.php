<?php
namespace Collective;

/**
 * Shows the conversation about an idea, with a field for one's own answer below it. Visitors are asked to sign in, or have a button for it if
 * the format lets them begin. So has everybody where the page asks something else already: one question at a time.
 *
 *     $post = make('post'); make('comment', ['parent' => $post->id, 'text' => '<p>First</p>'], ben());
 *     $html = (string) Idea::talk($post->recount());
 *     [str_contains($html, '1 comment'), str_contains($html, '<p>First</p>'), str_contains($html, '/sign-in?go='), str_contains($html, '/do/reply')]  →  [true, true, true, false]
 *     welcomes('post', 'reply');
 *     str_contains(Idea::talk($post), 'href="/do/reply?about=' . $post->id . '"')  →  true
 *     str_contains(Idea::talk(make('question', ['title' => 'Why?'], ada())), 'Answers')  →  true
 *     Setting::set('joining', 'nobody');
 *     str_contains(Idea::talk($post), '/do/reply')  →  false
 *     Person::current(ben());
 *     str_contains(Idea::talk($post), 'action="/do/reply"')  →  true
 */
return function (Idea $idea): Html {
    $person = Person::current();
    if (! $idea->word()->talk || $idea->state === 'draft') { return Html::raw(''); }
    $wanted = Input::text('talk');
    $sort = in_array($wanted, ['oldest', 'newest', 'best'], true) ? $wanted : ($idea->kind === 'question' ? 'best' : 'oldest');
    $view = new View(['kinds' => ['comment'], 'root' => $idea->id, 'answers' => true, 'sort' => $sort, 'display' => 'talk', 'size' => 100, 'bar' => false, 'id' => 'talk', 'leaf' => 'talk_page', 'title' => Actions::get('reply')->called('Many', [], $idea), 'states' => ['public', ...($person->may('approve', $idea) ? ['waiting'] : []), ...($idea->state === 'public' ? [] : ['away'])]], ['page' => Input::number('talk_page', 1)], $idea->url() . ($wanted === $sort ? "?talk=$sort" : ''));
    $mayAnswer = Action::fits(Actions::get('reply'), $idea) || Action::begins(Actions::get('reply'), $idea);
    return Html::section(['class' => 'card', 'id' => 'talk', 'aria-labelledby' => 'talk-title'],
        Html::div(['class' => 'row'], Html::h2(Actions::get('reply')->called($idea->replies ? 'count' : 'Many', ['n' => $idea->replies], $idea), ['id' => 'talk-title', 'class' => 'grow']),
            $idea->replies > 2 ? array_map(static fn ($id, $title) => Html::a($title, ['href' => $idea->url() . "?talk=$id#talk", 'class' => 'small', 'aria-current' => $id === $sort ? 'true' : null, 'rel' => 'nofollow']), ['oldest', 'newest', 'best'], [t('In order'), t('Newest first'), t('Best first')]) : null),
        Html::div(['id' => "talk-$idea->id", 'data-talk' => $idea->id], $view->contents()),
        $mayAnswer ? ($person->id && ! Wizard::$isAsking ? Talk::field('reply', $idea) : Html::p(Html::a(Actions::get('reply')->called('Do', [], $idea), ['href' => "/do/reply?about=$idea->id", 'class' => 'button main-button', 'data-does' => 'ask', 'rel' => 'nofollow'])))
            : ($idea->locked ? Html::p(['class' => 'muted'], Icon::show('lock'), ' ', t('This conversation is closed.')) : ($person->id ? Html::p(t('You cannot comment here.'), ['class' => 'muted']) : Html::p(Html::a(t('Sign in to join the conversation'), ['href' => '/sign-in?go=' . rawurlencode($idea->url() . '#talk'), 'class' => 'button'])))));
};
