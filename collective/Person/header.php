<?php
namespace Collective;

/**
 * Shows the top of a person's page: pictures, name, buttons, and all that they say about themselves. What they have not said is not there.
 *
 *     $html = (string) Person::header(ada());
 *     [str_contains($html, '<h1>Ada'), str_contains($html, '@ada'), str_contains($html, 'class="facts"')]  →  [true, true, false]
 *     ada()->city = 'Leeds'; ada()->tags = ['roses'];
 *     [str_contains(Person::header(ada()), 'Leeds'), str_contains(Person::header(ada()), 'href="/tag/roses"')]  →  [true, true]
 */
return function (Person $idea): Html {
    $person = Person::current();
    $cover = File::list($idea->cover)[0] ?? null;
    $url = $idea->url();
    $follows = (int) Db::value('SELECT COUNT(*) FROM {link} WHERE source = ? AND relation = \'follows\'', [$idea->id]);
    return Html::section(['class' => 'card profile-card', 'data-idea' => $idea->id], Html::div(['class' => 'banner'], $cover ? Html::img(['src' => File::resized($cover['url'], 1200), 'alt' => '']) : null),
        Html::div(['class' => 'profile'], Idea::avatar($idea, 'large', false), Html::div(['class' => 'grow'], Html::h1($idea->title, $idea->verified ? [' ', Icon::show('badge-check', t('Verified'))] : null), Html::div("@$idea->name" . ($idea->pronouns ? " · $idea->pronouns" : ''), $person->id && $person->id !== $idea->id && Link::exists($idea->id, 'follows', $person->id) ? [' ', Html::span(t('Follows you'), ['class' => 'badge'])] : null, ['class' => 'muted'])),
            Html::div(['class' => 'buttons', 'data-with' => $idea->id], $idea->together(), $person->id && $person->id !== $idea->id && Action::fits(Actions::get('write'), $idea, $person) ? Html::a(['href' => "/messages/with/$idea->name", 'class' => 'button small-button'], Icon::show('mail'), t('Message')) : null, $idea->menu())),
        $idea->state === 'hidden' ? Html::p(['class' => 'note'], Icon::show('user-x'), t('This person has been suspended.'), $idea->why ? ' ' . t('Reason: {why}', ['why' => (string) $idea->why]) : null) : null,
        $idea->contents('about'), $idea->contents('facts'), Button::row($idea),
        $idea->tags ? Html::ul(['class' => 'tags'], array_map(static fn ($tag) => Html::li(Html::a("#$tag", ['href' => Tag::address((string) $tag)])), (array) $idea->tags)) : null,
        Html::div(['class' => 'profile-numbers'], Html::a(Html::b(Text::number($idea->followers)), ' ', t($idea->followers === 1 ? 'Follower' : 'Followers'), ['href' => "$url/followers"]), Html::a(Html::b(Text::number($follows)), ' ', t('Following'), ['href' => "$url/following"]), Html::span(t('Here since {date}', ['date' => Time::date($idea->created, 'F Y')]), ['class' => 'muted'])));
};
