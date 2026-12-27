<?php
namespace Collective;

/**
 * The sentences about oneself. What profiles do not hold here is not in them.
 *
 *     str_contains((Actions::get('shape_me')->part('sentences'))([], [])['what'], '{city}')  →  true
 */
return function (array $ideas = [], array $values = []): array {
    $asked = Field::asked('person');
    return ['what' => t('I am called {title}.') . (isset($asked['city']) ? ' ' . t('I live in {city}.') : '') . (isset($asked['tags']) ? ' ' . t('I like {tags}.') : ''),
        'how' => t('I see the network {tone}, with {scale} letters, in {language}. I move around {home}.'), 'who' => t('{audience} can see my page.')];
};
