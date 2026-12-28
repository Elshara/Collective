<?php
namespace Collective;

/**
 * Shows the top of a space: pictures, name, what it is about, and a button for joining.
 *
 *     $space = make('space', ['title' => 'Gardeners', 'name' => 'gardeners', 'summary' => 'All about slugs'], ada());
 *     $html = (string) Space::header($space);
 *     [str_contains($html, '<h1>Gardeners</h1>'), str_contains($html, 'All about slugs')]  →  [true, true]
 */
return function (Space $space): Html {
    $cover = File::list($space->cover)[0] ?? null;
    $person = Person::current();
    return Html::section(['class' => 'card profile-card', 'data-idea' => $space->id], Html::div(['class' => 'banner'], $cover ? Html::img(['src' => File::resized($cover['url'], 1200), 'alt' => '']) : null),
        Html::div(['class' => 'profile'], Idea::avatar($space, 'large', false), Html::div(['class' => 'grow'], Html::h1($space->title), Html::div(Text::count($space->members, 'One member', '{n} members') . ' · ' . ($space->contents === 'insiders' ? t('Private') : ($space->contents === 'members' ? t('For everyone who has signed in') : t('Open to everyone'))), ['class' => 'muted'])),
            Html::div(['class' => 'buttons', 'data-with' => $space->id], $space->together(), $person->id && $space->roleOf($person) !== null ? Html::a(['href' => "/do/invite?about=$space->id", 'class' => 'button small-button', 'data-does' => 'ask'], Icon::show('user-plus'), t('Invite')) : null, $space->menu())),
        $space->summary !== '' ? Html::p($space->summary, ['class' => 'summary']) : null, Button::row($space),
        $space->guidelines ? Html::details(['class' => 'more'], Html::summary(t('Rules of the space')), Html::div(['class' => 'prose'], Html::raw((string) $space->guidelines))) : null);
};
