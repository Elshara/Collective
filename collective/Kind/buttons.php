<?php
namespace Collective;

/**
 * Shows the buttons that somebody has built for a format, below what it asks: what each does, for whom it is, and one more.
 *
 *     Person::current(olivia());
 *     $button = make('action', ['title' => 'I have tried it', 'does' => 'keep', 'kinds' => ['post']], olivia());
 *     $shown = (string) Kind::buttons(Kinds::get('post'));
 *     [str_contains($shown, "href=\"/do/edit?about=$button->id\""), str_contains($shown, 'remembers who has pressed it'), str_contains($shown, '/do/publish?kind=action&amp;kinds=post')]  →  [true, true, true]
 *     str_contains((string) Kind::buttons(Kinds::get('event')), 'I have tried it')  →  false
 *     Person::current(ben());
 *     Kind::buttons(Kinds::get('post'))->isEmpty()  →  true
 */
return function (Word $kind): Html {
    $person = Person::current();
    if (! $person->may('publish', 'action')) { return Html::raw(''); }
    $buttons = array_filter(Find::kind('action', ['states' => ['public', 'draft'], 'sort' => 'oldest'], $person)->ideas(200), static fn ($button) => ! $button->place && in_array($kind->name, (array) $button->kinds, true) && $person->may('edit', $button));
    $line = static function (Idea $button): Html {
        $says = [Button::says($button), $button->state === 'draft' ? t('not finished yet') : Idea::shownTo($button)];
        return Html::li(Html::a($button->headline(60), ['href' => "/do/edit?about=$button->id", 'data-does' => 'ask']), ' ', Html::small(implode(', ', array_filter($says)), ['class' => 'muted']));
    };
    return Html::section(['class' => 'asked'],
        Html::h2($kind->name === 'person' ? t('Buttons on every profile') : t('Buttons on each of them')),
        $buttons ? Html::ul(['class' => 'asked-ones'], array_map($line, array_values($buttons))) : Html::p(t('None yet.'), ['class' => 'muted']),
        Html::p(Html::a(['href' => '/do/publish?' . http_build_query(['kind' => 'action', 'kinds' => $kind->name]), 'class' => 'button', 'data-does' => 'ask'], Icon::show('plus'), t('One more button'))));
};
