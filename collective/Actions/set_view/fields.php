<?php
namespace Collective;

/**
 * The questions about a list: what is in it, how it is seen, what this way of seeing it is for, and whose it is.
 *
 *     Person::current(ada()); $fields = (Actions::get('set_view')->part('fields'))([], ['of' => '/photos']);
 *     [isset($fields['display'], $fields['sort'], $fields['keep']), isset($fields['whose']), isset($fields['kinds'])]  →  [true, false, false]
 *     (Actions::get('set_view')->part('fields'))([], ['of' => '/settings'])  →  []
 */
return function (array $ideas, array $values): array {
    $view = View::at(is_string($values['of'] ?? null) ? $values['of'] : '');
    if (! $view) { return []; }
    $is = $view->find->view;
    $kinds = array_filter(array_map(static fn ($name) => Kinds::find((string) $name)?->called('Section'), array_combine($all = (array) ($view->facts['kinds'] ?? []) ?: array_keys(Kind::used()), $all)));
    $fields = $view->fields();
    $groups = ['' => t('Not at all')] + array_map(static fn ($field) => t((string) $field->title), array_filter($fields, static fn ($field, $name) => in_array($name, ['kind', 'person', 'place', 'tags'], true) || $field->type()->is('choice') || $field->type()->is('yes'), ARRAY_FILTER_USE_BOTH));
    $displays = array_map(static fn ($word) => t((string) $word->title), $view->displays());
    $choice = static fn (string $title, array $options, mixed $default, array $more = []) => $more + ['type' => 'choice', 'title' => $title, 'options' => $options, 'literal' => true, 'required' => true, 'default' => (string) $default, 'question' => 'how'];
    return Field::list(array_filter([
        'kinds' => count($kinds) > 1 ? ['type' => 'choices', 'title' => 'What is in it?', 'options' => $kinds, 'literal' => true, 'default' => array_values(array_intersect((array) ($is['kinds'] ?? []), array_keys($kinds)))] : null,
        'words' => ($view->facts['words'] ?? '') === false ? null : ['type' => 'line', 'title' => 'Words that it contains', 'default' => (string) ($view->chosen['words'] ?? '')],
        'display' => count($displays) > 1 ? $choice('Shown as', $displays, isset($displays[$is['display'] ?? '']) ? $is['display'] : 'cards') : null,
        'sort' => count($sorts = $view->sorts()) > 1 ? $choice('What comes first?', $sorts, $is['sort'] ?? 'newest') : null,
        'turn' => ['type' => 'yes', 'title' => 'The other way round', 'default' => ! empty($view->chosen['turn']), 'question' => 'how'],
        'group' => count($groups) > 1 ? $choice('Divided by', $groups, $is['group'] ?? '', ['required' => false]) : null,
        'size' => $choice('How many at once?', ['10' => '10', '20' => '20', '50' => '50', '100' => '100'], in_array((string) $view->size(), ['10', '20', '50', '100'], true) ? $view->size() : 20),
        'keep' => ['type' => 'choice', 'title' => 'What shall become of it?', 'required' => true, 'default' => 'now', 'question' => 'why', 'options' => ['now' => 'Only look at it now', 'usual' => 'Always show this list like this', 'start' => 'Begin with it when I come', 'shortcut' => 'Keep it as a shortcut under “View”']],
        'title' => ['type' => 'line', 'title' => 'Name of the shortcut', 'most' => 60, 'default' => (string) ($view->facts['title'] ?? ''), 'when' => [['keep', 'is', 'shortcut']], 'question' => 'why'],
        'whose' => Person::current()->may('configure') ? ['type' => 'choice', 'title' => 'For whom?', 'required' => true, 'default' => 'me', 'question' => 'who', 'when' => [['keep', 'in', ['usual', 'start']]], 'options' => ['me' => 'Only for me', 'everyone' => 'For everybody who has not chosen anything else']] : null,
    ]));
};
