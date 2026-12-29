<?php
namespace Collective;

/**
 * The blanks in the sentences about oneself: what the profile holds, how somebody reads, who can see it.
 *
 *     Person::current(ada());
 *     array_slice(array_keys(Actions::get('shape_me')->fields([], [])), 0, 7)  →  ['title', 'city', 'tags', 'tone', 'scale', 'language', 'audience']
 *
 * Everything else that a profile can hold stands below them; what everybody is asked here, who joins, is not folded.
 *
 *     Action::run('shape_question', null, ['kind' => 'person', 'type' => 'line', 'ask' => 'What do you grow?'], olivia())->isGood()  →  true
 *     $fields = Actions::get('shape_me')->fields([], []);
 *     [$fields['what_do_you_grow']->group, $fields['birthday']->group]  →  ['', 'More']
 */
return function (array $ideas = [], array $values = []): array {
    $person = Person::current();
    $reads = Choice::fields('reading');
    $is = Choice::values($person, 'reading');
    $asked = Field::asked('person');
    $more = array_map(static fn ($field) => ['order' => 300 + (int) $field->order, 'group' => $field->isAsked || $field->required ? '' : 'More'] + $field->facts, array_diff_key($asked, ['title' => 0, 'city' => 0, 'tags' => 0, 'language' => 0, 'audience' => 0]));
    return Field::list(array_filter([
        'title' => ['icon' => 'user', 'title' => 'Your name', 'ask' => 'What shall we call you?', 'required' => true, 'most' => 100, 'default' => $person->title],
        'city' => isset($asked['city']) ? ['title' => 'Where you live', 'ask' => 'Where do you live?', 'most' => 80, 'example' => 'a place', 'default' => (string) $person->city] : null,
        'tags' => isset($asked['tags']) ? ['type' => 'tags', 'title' => 'What you like', 'ask' => 'What do you like?', 'example' => 'roses, chess', 'default' => (array) $person->tags] : null,
        'tone' => ['type' => 'choice', 'icon' => 'sun-moon', 'title' => 'Light or dark', 'ask' => 'Light or dark?', 'options' => ['auto' => 'as my device does', 'light' => 'light', 'dark' => 'dark'], 'required' => true, 'default' => $is['tone'], 'question' => 'how'],
        'scale' => ['type' => 'choice', 'icon' => 'a-large-small', 'title' => 'Size of the letters', 'ask' => 'How large shall the letters be?', 'options' => array_map('mb_strtolower', $reads['scale']->options()), 'literal' => true, 'required' => true, 'default' => (string) $is['scale'], 'question' => 'how'],
        'language' => ['type' => 'choice', 'icon' => 'languages', 'title' => 'Your language', 'ask' => 'Which language do you want to read?', 'options' => ['auto' => t('the language of my browser')] + $reads['language']->options(), 'literal' => true, 'required' => true, 'default' => (string) ($is['language'] ?? '') ?: 'auto', 'question' => 'how'],
        'audience' => ['type' => 'choice', 'icon' => 'eye', 'title' => 'Who can see your page', 'ask' => 'Who can see your page?', 'options' => ['everyone' => 'Everyone', 'members' => 'Members', 'followers' => 'My followers', 'friends' => 'My friends', 'me' => 'Nobody else'], 'required' => true, 'default' => $person->audience ?: Network::audience(), 'question' => 'who'],
    ]) + $more);
};
