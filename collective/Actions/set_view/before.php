<?php
namespace Collective;

/**
 * Returns how a list is shown now, and whether it is what somebody sees first or a shortcut.
 *
 *     Person::current(ada());
 *     Reader::find('Actions/set_view', 'before')([], ['of' => '/photos'])['display']  →  'gallery'
 *     ada()->shortcuts = [['title' => 'My pictures', 'address' => '/photos', 'icon' => 'image']];
 *     Reader::find('Actions/set_view', 'before')([], ['of' => '/photos'])['shortcut']  →  'My pictures'
 */
return function (array $ideas, array $values = []): array {
    $view = View::at(is_string($values['of'] ?? null) ? $values['of'] : '');
    if (! $view) { return []; }
    $is = $view->find->view;
    $person = Person::current();
    $path = rawurldecode((string) parse_url($view->path, PHP_URL_PATH));
    $address = $view->address();
    $shortcut = array_values(array_filter((array) $person->shortcuts, static fn ($one) => $one['address'] === $address))[0]['title'] ?? '';
    return ['display' => (string) ($is['display'] ?? 'cards'), 'sort' => (string) ($is['sort'] ?? 'newest'), 'turn' => ! empty($view->chosen['turn']), 'group' => (string) ($is['group'] ?? ''), 'size' => in_array((string) $view->size(), ['10', '20', '50', '100'], true) ? (string) $view->size() : '20',
        'start' => $person->starts === $address ? 'me' : (Setting::get('start') === $address ? 'everyone' : ''), 'shortcut' => $shortcut, 'everyone' => ! empty(((array) Setting::get('usual', []))[$path])];
};
