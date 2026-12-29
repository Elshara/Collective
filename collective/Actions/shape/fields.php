<?php
namespace Collective;

/**
 * The blanks in the sentences about a format: a new one, or one that exists. Profiles are a format as well.
 *
 *     $fields = Actions::get('shape')->part('fields');
 *     array_keys($fields([], []))  →  ['title', 'parts', 'display', 'sort', 'text', 'does', 'who', 'sees', 'guests', 'like']
 *     [isset($fields([], ['kind' => 'event'])['like']), $fields([], ['kind' => 'event'])['title']->default, array_keys($fields([], ['kind' => 'person']))]  →  [false, 'Event', ['parts', 'display', 'sort']]
 *     array_diff(array_keys($fields([], ['kind' => 'event'])), array_keys($fields([], [])))  →  [9 => 'plural', 10 => 'icon', 11 => 'address', 12 => 'schema']
 *
 * What stands inside of other ideas, such as a comment, has no list of its own.
 *
 *     array_keys($fields([], ['kind' => 'comment']))  →  ['title', 'parts', 'plural', 'icon']
 *
 * What is not there is said so.
 *
 *     $fields([], ['kind' => 'nonsense'])  →  throws
 *
 * Nothing is chosen beforehand, apart from what follows from the words that somebody has written already.
 *
 *     $fields([], ['words' => 'Apple pie'])['parts']->default  →  []
 *     $fields([], ['words' => "Apple pie\nPeel the apples first."])['parts']->default  →  ['text']
 *     $fields([], ['words' => 'Tea and cake tomorrow 15:00'])['parts']->default  →  ['new_span']
 *     $fields([], ['words' => "Wine\n- red\n- white"])['parts']->default  →  ['new_lines']
 */
return function (array $ideas = [], array $values = []): array {
    $kind = Kinds::find(is_string($values['kind'] ?? null) ? $values['kind'] : '');
    if (! $kind && ($values['kind'] ?? '') !== '') { throw new Problem(t('There is no such format.'), '', 404); }
    [$parts, $has] = Kind::parts($kind);
    // What somebody has written or sent already says what it may hold
    $signs = Talk::signs(! $kind && is_string($values['words'] ?? null) ? $values['words'] : '');
    $sent = array_filter(explode(',', is_string($values['sent'] ?? null) ? $values['sent'] : ''));
    if (! $kind) { $has = [...$signs['address'] === '' && count($signs['list']) < 2 && ($signs['lines'] > 1 || $signs['length'] > 100) ? ['text'] : [], ...$signs['when'] ? ['new_span'] : [], ...$signs['address'] !== '' ? ['new_web'] : [], ...count($signs['list']) > 1 ? ['new_lines'] : [], ...$sent ? [count($sent) > 1 ? 'new_files' : 'new_picture'] : []]; }
    $first = static fn (array $options) => array_map(static fn ($title) => (string) $title, $options);
    // It works like something that exists: this brings its buttons along, and what they do by themselves
    $likes = ['post' => 'It is read, and people talk about it', 'event' => 'It takes place, and people say whether they come', 'question' => 'It asks, and the best answer goes to the top', 'poll' => 'It is voted on', 'project' => 'It is worked on, step by step', 'album' => 'It holds other things', 'sentence' => 'It has blanks that others fill in'];
    // Only what works with what one of them holds: a calendar needs a time
    $types = array_map(static fn ($part) => str_starts_with((string) $part, 'new_') ? substr((string) $part, 4) : (string) ($kind ? Field::all($kind->name)[$part] ?? null : null)?->type()->name, (array) ($values['parts'] ?? $has));
    // How it works brings along what that needs
    if (! $kind && ($like = Kinds::find(is_string($values['like'] ?? null) ? $values['like'] : 'post')) && $like->name !== 'post') { $types = [...$types, ...array_values(array_map(static fn ($field) => $field->type()->name, Field::all($like->name)))]; }
    $displays = array_filter(Displays::all(), static fn ($one) => $one->name === $kind?->display || View::fits($one, [$kind?->name ?? (isset($like) && $like ? $like->name : 'post')], $types));
    uasort($displays, static fn ($a, $b) => $a->order <=> $b->order);
    $welcomes = Kind::welcomes($kind ?? Kinds::get(isset($like) && $like ? $like->name : 'post'));
    $fields = [
        'title' => ['icon' => 'heading', 'title' => 'What one of them is called', 'ask' => $kind ? 'What is one of them called?' : 'What do you want people to add? What is one of them called?', 'why' => 'By this name it stands in the menu, in lists and on buttons.', 'required' => true, 'most' => 40, 'example' => 'Recipe', 'default' => $kind ? t((string) $kind->title) : ''],
        'parts' => ['type' => 'choices', 'icon' => 'rows-3', 'title' => 'What it holds', 'ask' => 'What does it hold?', 'help' => 'Each of these becomes a question to whoever adds one.', 'without' => 'Only its name', 'isAsked' => ! $kind, 'options' => $parts, 'literal' => true, 'default' => $has],
        'display' => View::looks($displays) + ['icon' => 'layout-grid', 'title' => 'How they are shown', 'ask' => 'How are they shown?', 'why' => 'So they look in every list that says nothing else.', 'isAsked' => ! $kind, 'required' => true, 'default' => isset($displays[$kind?->display ?? '']) ? $kind->display : 'cards', 'question' => 'how'],
        'sort' => ['type' => 'choice', 'icon' => 'arrow-up-down', 'title' => 'What comes first', 'ask' => 'Which of them comes first?', 'options' => $first((new Field('sort', ['type' => 'measure']))->options()), 'literal' => true, 'required' => true, 'default' => $kind->sort ?? 'newest', 'question' => 'how'],
        'text' => ['icon' => 'target', 'title' => 'What it is for', 'ask' => 'What is it for?', 'most' => 200, 'example' => 'cooking together', 'default' => (string) Idea::get((int) $kind?->idea)?->text, 'question' => 'why'],
        'does' => ['type' => 'choices', 'icon' => 'hand', 'title' => 'What people can do with it', 'ask' => 'What can people do with it?', 'why' => 'Each of these is a function in the menu of every single one.', 'isAsked' => ! $kind, 'without' => 'Only look at it', 'options' => ['talk' => t('comment'), 'reacts' => t('react'), 'sharing' => t('share it'), 'saving' => t('save it for later')], 'literal' => true, 'default' => $kind ? array_keys(array_filter(['talk' => $kind->talk, 'reacts' => $kind->reacts, 'sharing' => $kind->sharing !== false, 'saving' => $kind->saving !== false])) : [], 'question' => 'why'],
        'who' => ['type' => 'choice', 'icon' => 'user-plus', 'title' => 'Who can make one', 'ask' => 'Who can make one?', 'options' => ['member' => 'Every member', 'moderator' => 'Moderators', 'administrator' => 'Administrators'], 'default' => array_values(array_intersect(['member', 'moderator', 'administrator'], (array) ($kind?->who['publish'] ?? ['member'])))[0] ?? 'member', 'required' => true, 'question' => 'who'],
        'sees' => ['type' => 'choice', 'icon' => 'eye', 'title' => 'Who can see them', 'ask' => 'Who can see what people add?', 'why' => 'Here you decide it for all of them, or leave it to whoever adds one.', 'help' => $kind ? 'This is for new ones. What is there already stays as it is.' : null, 'options' => Kind::audiences(), 'literal' => true, 'isAsked' => ! $kind && Setting::get('privacy') === 'chosen', 'required' => true, 'default' => $kind || Setting::get('privacy') !== 'chosen' ? ((string) $kind?->sees ?: 'each') : null, 'question' => 'who',
            'icons' => ['each' => 'help-circle'] + (array) Fields::get('audience')->icons, 'explains' => ['each' => 'Whoever adds one says it'] + array_intersect_key((array) Fields::get('audience')->explains, ['everyone' => 1, 'members' => 1])],
        'guests' => ['type' => 'choices', 'icon' => 'log-in', 'title' => 'What visitors can begin', 'ask' => 'What can visitors begin before they have an account?', 'help' => 'They say who they are at the end, and what they have begun is kept.', 'without' => 'Nothing', 'options' => $welcomes, 'literal' => true, 'default' => array_values(array_intersect((array) $kind?->guests, array_keys($welcomes))), 'question' => 'who'],
        'like' => ['type' => 'choice', 'icon' => 'puzzle', 'title' => 'What it does', 'ask' => 'How does it work?', 'options' => array_filter($likes, static fn ($name) => Kinds::exists($name), ARRAY_FILTER_USE_KEY), 'default' => 'post', 'required' => true, 'question' => 'why'],
    ];
    if ($kind) {
        $asked = Field::asked('kind');
        foreach (['plural', 'icon', 'address', 'schema'] as $name) { $fields[$name] = ['group' => 'More', 'order' => 200, 'default' => $name === 'plural' ? t((string) $kind->plural) : (string) $kind->$name] + $asked[$name]->facts; }
        $fields['parts'] = ['group' => 'More'] + $fields['parts'];
        unset($fields['like']);
    }
    if ($kind?->name === 'person') {
        $fields['parts'] = ['title' => 'What people say about themselves', 'ask' => 'What do people say about themselves when they join?', 'help' => 'Each of these becomes a question. You can add questions of your own at any time.', 'without' => 'Only their name'] + $fields['parts'];
        return Field::list(array_intersect_key($fields, ['parts' => 1, 'display' => 1, 'sort' => 1]));
    }
    return Field::list($kind?->group === 'inner' ? array_intersect_key($fields, ['title' => 1, 'parts' => 1, 'plural' => 1, 'icon' => 1]) : $fields);
};
