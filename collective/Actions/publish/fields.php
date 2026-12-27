<?php
namespace Collective;

/**
 * The fields of the kind that is chosen, and when it is to appear.
 *
 *     array_key_exists('time', (Actions::get('publish')->part('fields'))([], ['kind' => 'event']))  →  true
 *     (Actions::get('publish')->part('fields'))([], ['kind' => 'nonsense'])  →  throws
 */
return function (array $ideas, array $values): array {
    $kind = Kinds::find(is_string($values['kind'] ?? null) ? $values['kind'] : 'post') ?? throw new Problem(t('There is no such kind of content.'), '', 404);
    $more = ['state' => ['question' => 'how', 'type' => 'choice', 'title' => 'Save it as', 'ask' => 'What shall become of it?', 'options' => ['public' => 'Published', 'draft' => 'A draft that only I can see'], 'default' => 'public', 'order' => 96, 'group' => 'More'],
        'published' => ['type' => 'moment', 'title' => 'Publish it later', 'ask' => 'When shall it appear?', 'help' => 'Leave it empty to publish it now', 'order' => 97, 'group' => 'More']];
    return Field::askedIn($kind->name, is_scalar($values['place'] ?? null) ? Idea::written((string) $values['place']) : null) + ($kind->group === 'building' ? [] : Field::list($more));
};
