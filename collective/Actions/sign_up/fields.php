<?php
namespace Collective;

/**
 * Asks for what is needed to join: name, address, password, the fields of a person that are marked for it ("join"), and
 * a word on why if the owner decides who may join.
 *
 *     array_keys(Actions::get('sign_up')->fields([], []))  →  ['title', 'email', 'password']
 *     Setting::set('joining', 'ask');
 *     array_keys(Actions::get('sign_up')->fields([], []))  →  ['title', 'email', 'password', 'hello']
 */
return function (array $ideas, array $values): array {
    $fields = ['title' => ['type' => 'line', 'title' => 'Your name', 'ask' => 'What shall we call you?', 'help' => 'As others will see it. It does not have to be your real name.', 'required' => true, 'most' => 100, 'fills' => 'name', 'order' => 1],
        'email' => ['type' => 'email', 'title' => 'E-mail address', 'ask' => 'What is your e-mail address?', 'help' => 'Nobody else sees it.', 'required' => true, 'fills' => 'email', 'order' => 2],
        'password' => ['type' => 'password', 'title' => 'Password', 'ask' => 'Which password do you want to use?', 'help' => 'At least 8 characters. Several words are easy to remember and hard to guess.', 'required' => true, 'order' => 3]];
    if (Setting::get('joining') === 'ask') { $fields['hello'] = ['type' => 'plain', 'title' => 'Why would you like to join?', 'isAsked' => true, 'most' => 1000, 'order' => 60]; }
    $rules = Idea::called('page', 'terms');
    if ($rules) { $fields['agrees'] = ['type' => 'yes', 'title' => t('I agree with “{title}” ({address})', ['title' => $rules->title, 'address' => $rules->url(true)]), 'required' => true, 'order' => 90]; }
    // What the owner wants to know from everybody who joins is asked one by one as well
    return Field::list($fields) + array_map(static fn ($field) => new Field($field->name, ['isAsked' => true] + $field->facts), array_filter(Field::asked('person'), static fn ($field) => (bool) $field->join));
};
