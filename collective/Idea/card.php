<?php
namespace Collective;

/**
 * Shows a whole idea: who has made it, its contents, and buttons. In lists long texts are shortened; with $isWhole it is
 * the idea's own page.
 *
 *     $post = make('post', ['title' => 'Roses', 'text' => '<p>Red</p>'], ada());
 *     $html = (string) Idea::card($post);
 *     [str_contains($html, '<h2><a href="' . $post->url() . '" rel="bookmark">Roses</a></h2>'), str_contains($html, '<p>Red</p>')]  →  [true, true]
 *     str_contains(Idea::card($post, true), '<h1>Roses</h1>')  →  true
 *     str_contains(Idea::card(make('post', ['title' => '', 'text' => 'Look here'], ada())), '<span class="only-heard">: Look here</span></h2>')  →  true
 *     str_contains(Idea::card(make('post', ['warning' => 'Spoiler', 'text' => '<p>He did it</p>'])), '<summary><svg')  →  true
 */
return function (Idea $idea, bool $isWhole = false): Html {
    $title = $idea->title === '' ? null : ($isWhole ? Html::h1($idea->title) : Html::h2(Html::a($idea->title, ['href' => $idea->url(), 'rel' => 'bookmark'])));
    $isLong = ! $isWhole && (strlen($idea->text) > 1800 || $idea->word()->feature && $idea->text !== '');
    $body = $isLong
        ? Html::p(Text::excerpt($idea->summary !== '' ? htmlspecialchars($idea->summary, ENT_NOQUOTES) : $idea->text, $idea->word()->feature ? 280 : 600), ' ', Html::a(t('Read on'), ['href' => $idea->url(), 'aria-hidden' => 'true', 'tabindex' => '-1'])) // the title leads there as well
        : $idea->contents('body');
    $original = $idea->shared ? Idea::get((int) $idea->shared) : null;
    $shared = ! $original ? ($idea->shared ? Html::p(t('What was shared does not exist any more.'), ['class' => 'shared muted']) : null)
        : (Person::current()->sees($original) ? Html::div(['class' => 'shared'], $original->by(false), $original->title !== '' ? Html::h3(Html::a($original->title, ['href' => $original->url()])) : null, $original->contents('head'), strlen($original->text) > 1800 ? Html::p(Text::excerpt($original->text, 400)) : $original->contents('body'), $original->peek()) : Html::p(t('You are not allowed to see what was shared.'), ['class' => 'shared muted']));
    $inside = Html::join([$idea->contents('head'), $isWhole && $idea->summary !== '' && $idea->word()->feature ? Html::p($idea->summary, ['class' => 'summary']) : null, $body, $shared, $isWhole || ! $isLong ? $idea->contents('facts') : null, $idea->inside($isWhole), $isWhole ? null : $idea->peek(), $idea->contents('tags')]);
    $closed = $idea->word()->can('closed') ? $idea->word()->closed($idea, Person::current()) : null;
    if ($closed) { $inside = Html::p(['class' => 'note'], Icon::show('lock'), $closed); }
    if ($idea->warning && ! $closed) { $inside = Html::details(['class' => 'warning-box'], Html::summary(Icon::show('eye-off'), $idea->warning), $inside); }
    $extra = $isWhole && ! $closed && $idea->word()->can('more') ? $idea->word()->more($idea) : null;
    return Html::article(['class' => ['idea', "kind-$idea->kind"], 'id' => "idea-$idea->id", 'data-idea' => $idea->id],
        $idea->why && $idea->state === 'hidden' ? Html::p(['class' => 'note'], Icon::show('eye-off'), t('Hidden: {why}', ['why' => (string) $idea->why])) : null,
        $idea->by(true, $isWhole ? 1 : 2), $title, $inside, $extra, Button::row($idea), $idea->doings());
};
