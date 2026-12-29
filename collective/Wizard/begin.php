<?php
namespace Collective;

/**
 * Makes the start page of a wizard: how many questions follow and what becomes of the answers, "Start" and the way back to the menu, and then each question with the reason
 * why it is asked and what happens without an answer. So nobody has to begin in order to find out what it is about, and nothing is lost by turning back. What it does
 * stands above it, below the title. Whoever comes back to something begun sees what they have said, and goes on.
 *
 *     Person::current(ada());
 *     $html = (string) Wizard::of(Actions::get('publish'), [], ['kind' => 'event', 'step' => '_start'])->show();
 *     [str_contains($html, '2 questions'), substr_count($html, '<li>'), str_contains($html, '>Start</a>'), str_contains($html, '>Back to the menu</a>'), str_contains($html, '<form')]  →  [true, 2, true, true, false]
 *     $draft = make('event', ['title' => 'Picnic', 'state' => 'draft', 'audience' => 'everyone'], ada());
 *     $html = (string) Wizard::of(Actions::get('edit'), [$draft], ['step' => '_start'])->show();
 *     [str_contains($html, 'One question is still open'), str_contains($html, 'Your answer: Picnic'), str_contains($html, '>Go on</a>')]  →  [true, true, true]
 */
return function (Wizard $wizard): Html {
    [$fields, $values] = $wizard->read();
    $steps = array_intersect_key($wizard->steps(), $fields);
    $open = count(array_filter($steps, static fn ($isDone) => ! $isDone));
    $isBegun = $open < count($steps);
    [$count, $says] = [Field::id('begin-count'), Field::id('begin-says')];
    $example = $wizard->example;
    $hidden = static fn (string $name, mixed $value) => Html::input(['type' => 'hidden', 'name' => $name, 'value' => (string) $value]);
    $known = $wizard->known();
    return Html::div(['class' => 'begin'],
        $example ? Html::p(Example::place($example), ['class' => 'ask-count']) : null,
        Html::p($isBegun ? ($open ? Text::count($open, 'One question is still open', '{n} questions are still open') : t('All questions are answered')) : Text::count($open, 'One question', '{n} questions'), ['class' => 'ask-count', 'id' => $count]),
        $example ? Html::p(['class' => 'because'], Icon::show('lightbulb'), Html::span($example['why'])) : null,
        Html::p($wizard->becomes(), ['class' => 'begin-says', 'id' => $says]),
        Html::div(['class' => 'buttons'], Html::a($isBegun ? t('Go on') : t('Start'), ['href' => $wizard->address($wizard->next()), 'class' => 'button main-button', 'data-walks' => 'on', 'data-first' => true, 'aria-describedby' => "$count $says"]), $wizard->leave()),
        $example ? Html::form(['method' => 'post', 'action' => "/do/{$wizard->action->name}", 'data-does' => 'act'], $hidden('_form', '1'), $hidden('_step', $wizard->next() ?: array_key_first($steps)), array_map($hidden, array_keys($known), $known), Example::ways($wizard, '')) : null,
        Html::h3(t('What is asked'), ['class' => 'begin-title']),
        Html::ol(['class' => 'begin-steps'], array_map(static fn ($name, $isDone) => Html::li($wizard->explain($fields[$name], $isDone, $values[$name] ?? null)), array_keys($steps), $steps)),
        Person::current()->id ? Html::p(['class' => 'begin-off'], Html::a(t('Always begin with the first question'), ['href' => '/do/choose?page=reading&step=starts&_alone=1', 'data-does' => 'ask', 'data-aside' => true, 'rel' => 'nofollow'])) : null);
};
