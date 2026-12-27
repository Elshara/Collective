<?php
namespace Collective;

/**
 * The blanks in the sentences about oneself: what the profile holds, how somebody reads, who can see it.
 *
 *     Person::current(ada());
 *     array_keys((Actions::get('shape_me')->part('fields'))([], []))  →  ['title', 'city', 'tags', 'tone', 'scale', 'language', 'home', 'audience']
 */
return function (array $ideas = [], array $values = []): array {
    $person = Person::current();
    $reads = Choice::fields('reading');
    $is = Choice::values($person, 'reading');
    $asked = Field::asked('person');
    return Field::list(array_filter([
        'title' => ['title' => 'Your name', 'required' => true, 'most' => 100, 'default' => $person->title],
        'city' => isset($asked['city']) ? ['title' => 'Where you live', 'most' => 80, 'example' => 'a place', 'default' => (string) $person->city] : null,
        'tags' => isset($asked['tags']) ? ['type' => 'tags', 'title' => 'What you like', 'example' => 'roses, chess', 'default' => (array) $person->tags] : null,
        'tone' => ['type' => 'choice', 'title' => 'Light or dark', 'options' => ['auto' => 'as my device does', 'light' => 'light', 'dark' => 'dark'], 'required' => true, 'default' => $is['tone'], 'question' => 'how'],
        'scale' => ['type' => 'choice', 'title' => 'Size of the letters', 'options' => array_map('mb_strtolower', $reads['scale']->options()), 'literal' => true, 'required' => true, 'default' => (string) $is['scale'], 'question' => 'how'],
        'language' => ['type' => 'choice', 'title' => 'Your language', 'options' => ['auto' => t('the language of my browser')] + $reads['language']->options(), 'literal' => true, 'required' => true, 'default' => (string) ($is['language'] ?? '') ?: 'auto', 'question' => 'how'],
        'home' => ['type' => 'choice', 'title' => 'How you move around', 'options' => ['talk' => 'in the conversation', 'news' => 'with menus'], 'required' => true, 'default' => $is['home'], 'question' => 'how'],
        'audience' => ['type' => 'choice', 'title' => 'Who can see your page', 'options' => ['everyone' => 'Everyone', 'members' => 'Members', 'followers' => 'My followers', 'friends' => 'My friends', 'me' => 'Nobody else'], 'required' => true, 'default' => $person->audience ?: 'everyone', 'question' => 'who'],
    ]));
};
