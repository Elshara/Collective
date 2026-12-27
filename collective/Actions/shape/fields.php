<?php
namespace Collective;

/**
 * The blanks in the sentences about a format: a new one, or one that exists. Profiles are a format as well.
 *
 *     $fields = Actions::get('shape')->part('fields');
 *     array_keys($fields([], []))  →  ['title', 'parts', 'display', 'sort', 'text', 'does', 'who', 'like']
 *     [isset($fields([], ['kind' => 'event'])['like']), $fields([], ['kind' => 'event'])['title']->default, array_keys($fields([], ['kind' => 'person']))]  →  [false, 'Event', ['parts', 'display', 'sort']]
 */
return function (array $ideas = [], array $values = []): array {
    $kind = Kinds::find(is_string($values['kind'] ?? null) ? $values['kind'] : '');
    [$parts, $has] = Kind::parts($kind);
    $first = static fn (array $options) => array_map(static fn ($title) => (string) $title, $options);
    // It works like something that exists: this brings its buttons along, and what they do by themselves
    $likes = ['post' => 'It is read, and people talk about it', 'event' => 'It takes place, and people say whether they come', 'question' => 'It asks, and the best answer goes to the top', 'poll' => 'It is voted on', 'project' => 'It is worked on, step by step', 'album' => 'It holds other things', 'sentence' => 'It has blanks that others fill in'];
    $fields = [
        'title' => ['title' => 'What one of them is called', 'required' => true, 'most' => 40, 'example' => 'Recipe', 'default' => $kind ? t((string) $kind->title) : ''],
        'parts' => ['type' => 'choices', 'title' => 'What it holds', 'options' => $parts, 'literal' => true, 'default' => $has],
        'display' => ['type' => 'choice', 'title' => 'How they are shown', 'options' => $first((new Field('display', ['type' => 'display']))->options()), 'literal' => true, 'required' => true, 'default' => $kind->display ?? 'cards', 'question' => 'how'],
        'sort' => ['type' => 'choice', 'title' => 'What comes first', 'options' => $first((new Field('sort', ['type' => 'measure']))->options()), 'literal' => true, 'required' => true, 'default' => $kind->sort ?? 'newest', 'question' => 'how'],
        'text' => ['title' => 'What it is for', 'most' => 200, 'example' => 'cooking together', 'default' => (string) Idea::get((int) $kind?->idea)?->text, 'question' => 'why'],
        'does' => ['type' => 'choices', 'title' => 'What people can do with it', 'options' => ['talk' => t('comment'), 'reacts' => t('react')], 'literal' => true, 'default' => array_keys(array_filter(['talk' => $kind->talk ?? true, 'reacts' => $kind->reacts ?? true])), 'question' => 'why'],
        'who' => ['type' => 'choice', 'title' => 'Who can make one', 'options' => ['member' => 'Every member', 'moderator' => 'Moderators', 'administrator' => 'Administrators'], 'default' => array_values(array_intersect(['member', 'moderator', 'administrator'], (array) ($kind?->who['publish'] ?? ['member'])))[0] ?? 'member', 'required' => true, 'question' => 'who'],
        'like' => ['type' => 'choice', 'title' => 'What it does', 'options' => array_filter($likes, static fn ($name) => Kinds::exists($name), ARRAY_FILTER_USE_KEY), 'default' => 'post', 'required' => true, 'question' => 'why'],
    ];
    return Field::list($kind?->name === 'person' ? array_intersect_key($fields, ['parts' => 1, 'display' => 1, 'sort' => 1]) : array_diff_key($fields, $kind ? ['like' => 1] : []));
};
