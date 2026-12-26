<?php
namespace Collective;

/**
 * Shows a whole thing: who has made it, its contents, and buttons. In lists long texts are shortened; with $isWhole it is
 * the thing's own page.
 *
 *     $post = make('post', ['title' => 'Roses', 'text' => '<p>Red</p>'], ada());
 *     $html = (string) Thing::card($post);
 *     [str_contains($html, '<h2><a href="' . $post->url() . '">Roses</a></h2>'), str_contains($html, '<p>Red</p>')]  →  [true, true]
 *     str_contains(Thing::card($post, true), '<h1>Roses</h1>')  →  true
 *     str_contains(Thing::card(make('post', ['warning' => 'Spoiler', 'text' => '<p>He did it</p>'])), '<summary><svg')  →  true
 */
return function (Thing $thing, bool $isWhole = false): Html {
    $title = $thing->title === '' ? null : ($isWhole ? Html::h1($thing->title) : Html::h2(Html::a($thing->title, ['href' => $thing->url()])));
    $isLong = ! $isWhole && (strlen($thing->text) > 1800 || $thing->word()->feature && $thing->text !== '');
    $body = $isLong
        ? Html::p(Text::excerpt($thing->summary !== '' ? htmlspecialchars($thing->summary, ENT_NOQUOTES) : $thing->text, $thing->word()->feature ? 280 : 600), ' ', Html::a(t('Read on'), ['href' => $thing->url(), 'aria-label' => t('Read on: {title}', ['title' => $thing->headline()])]))
        : $thing->contents('body');
    $original = $thing->shared ? Thing::get((int) $thing->shared) : null;
    $shared = ! $original ? ($thing->shared ? Html::p(t('What was shared does not exist any more.'), ['class' => 'shared muted']) : null)
        : (Person::current()->sees($original) ? Html::div(['class' => 'shared'], $original->by(false), $original->title !== '' ? Html::h3(Html::a($original->title, ['href' => $original->url()])) : null, $original->contents('head'), strlen($original->text) > 1800 ? Html::p(Text::excerpt($original->text, 400)) : $original->contents('body')) : Html::p(t('You are not allowed to see what was shared.'), ['class' => 'shared muted']));
    $inside = Html::join([$thing->contents('head'), $isWhole && $thing->summary !== '' && $thing->word()->feature ? Html::p($thing->summary, ['class' => 'summary']) : null, $body, $shared, $isWhole || ! $isLong ? $thing->contents('facts') : null, $thing->inside($isWhole), $thing->contents('tags')]);
    $closed = $thing->word()->can('closed') ? $thing->word()->closed($thing, Person::current()) : null;
    if ($closed) { $inside = Html::p(['class' => 'note'], Icon::show('lock'), $closed); }
    if ($thing->warning && ! $closed) { $inside = Html::details(['class' => 'warning-box'], Html::summary(Icon::show('eye-off'), $thing->warning), $inside); }
    $extra = $isWhole && ! $closed && $thing->word()->can('more') ? $thing->word()->more($thing) : null;
    return Html::article(['class' => ['thing', "kind-$thing->kind"], 'id' => "thing-$thing->id", 'data-thing' => $thing->id, 'aria-label' => $title ? null : t('{kind} by {name}', ['kind' => t((string) $thing->word()->title), 'name' => $thing->author()->title])],
        $thing->why && $thing->state === 'hidden' ? Html::p(['class' => 'note'], Icon::show('eye-off'), t('Hidden: {why}', ['why' => (string) $thing->why])) : null,
        $thing->by(), $title, $inside, $extra, $thing->doings());
};
