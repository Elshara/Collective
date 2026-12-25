<?php
namespace Collective;

/**
 * Shows the top of a person's page: pictures, name, numbers, buttons and tabs.
 *
 *     $html = (string) Person::header(ada(), Page::find('/@ada'));
 *     [str_contains($html, '<h1>Ada'), str_contains($html, '@ada'), str_contains($html, '/@ada/followers')]  →  [true, true, true]
 */
return function (Person $thing, Page $page): Html {
    $person = Person::current();
    $cover = File::list($thing->cover)[0] ?? null;
    $url = $thing->url();
    $follows = (int) Db::value('SELECT COUNT(*) FROM {link} WHERE source = ? AND relation = \'follows\'', [$thing->id]);
    return Html::section(['class' => 'card profile-card', 'data-thing' => $thing->id], Html::div(['class' => 'banner'], $cover ? Html::img(['src' => File::resized($cover['url'], 1200), 'alt' => '']) : null),
        Html::div(['class' => 'profile'], Thing::avatar($thing, 'large', false), Html::div(['class' => 'grow'], Html::h1($thing->title, $thing->verified ? [' ', Icon::show('badge-check', t('Verified'))] : null), Html::div("@$thing->name" . ($thing->pronouns ? " · $thing->pronouns" : ''), $person->id && $person->id !== $thing->id && Link::exists($thing->id, 'follows', $person->id) ? [' ', Html::span(t('Follows you'), ['class' => 'badge'])] : null, ['class' => 'muted'])),
            Html::div(['class' => 'buttons', 'data-with' => $thing->id], $thing->together(), $person->id && $person->id !== $thing->id && Action::fits(Actions::get('write'), $thing, $person) ? Html::a(['href' => "/messages/with/$thing->name", 'class' => 'button small-button'], Icon::show('mail'), t('Message')) : null, $thing->menu())),
        $thing->state === 'hidden' ? Html::p(['class' => 'note'], Icon::show('user-x'), t('This person has been suspended.'), $thing->why ? ' ' . t('Reason: {why}', ['why' => (string) $thing->why]) : null) : null,
        $thing->contents('about'),
        Html::div(['class' => 'profile-numbers'], Html::a(Html::b(Text::number($thing->followers)), ' ', t($thing->followers === 1 ? 'Follower' : 'Followers'), ['href' => "$url/followers"]), Html::a(Html::b(Text::number($follows)), ' ', t('Following'), ['href' => "$url/following"]), Html::span(t('Here since {date}', ['date' => Time::date($thing->created, 'F Y')]), ['class' => 'muted'])),
        Page::tabs($page));
};
