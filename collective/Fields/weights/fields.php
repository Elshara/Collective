<?php
namespace Collective;

/**
 * What counts, and how much it does.
 *
 *     array_keys((new Field('weights', ['type' => 'weights']))->fields())  →  ['what', 'weight']
 */
return function (Field $field, ?array $row = null): array {
    return Field::list([
        'what' => ['type' => 'choice', 'title' => 'What counts?', 'required' => true, 'options' => ['reactions' => 'Reactions', 'replies' => 'Comments', 'shares' => 'How often it was shared', 'saves' => 'How often it was saved', 'views' => 'Views', 'followers' => 'Followers', 'members' => 'Members', 'rating' => 'Stars']],
        'weight' => ['type' => 'number', 'title' => 'How much?', 'help' => 'Twice as much is 2, against it is -1', 'default' => 1, 'step' => 'any', 'least' => -1000, 'most' => 1000],
    ]);
};
