<?php
namespace Collective;

/**
 * What people are asked who have just joined: the questions that whoever builds the network has chosen. With "only", those that have to be
 * answered and have not been.
 *
 *     $fields = static fn ($values = []) => array_keys(Actions::get('introduce')->fields([], $values));
 *     $fields()  →  []
 *     Action::run('shape', null, ['kind' => 'person', 'parts' => ['city', 'tags']], olivia());
 *     [$fields(), $fields(['only' => 'missing'])]  →  [['city', 'tags'], []]
 */
return function (array $ideas, array $values): array {
    $person = Person::current();
    $isMissing = ($values['only'] ?? '') === 'missing';
    $fields = $isMissing ? $person->missing() : array_filter(Field::asked('person'), static fn ($field) => $field->name !== 'title' && ($field->isAsked || $field->required));
    $popular = isset($fields['tags']) ? Suggest::tags(16, 365) : [];
    if ($popular) { $fields['tags'] = new Field('tags', ['help' => t('For example: {tags}', ['tags' => implode(', ', $popular)])] + $fields['tags']->facts); }
    return $fields;
};
