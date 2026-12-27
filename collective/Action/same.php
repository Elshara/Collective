<?php
namespace Collective;

/**
 * Says how a program or a terminal does an action: with what has been given already, and an ellipsis for what is asked.
 *
 *     $post = make('post', ['title' => 'Roses'], ada()); Person::current(cora()); Pass::make(cora(), 'Script');
 *     $html = html_entity_decode((string) Action::same(Actions::get('edit'), [$post->id]));
 *     [str_contains($html, "collective.php edit $post->id --title=\"…\""), str_contains($html, "{\"about\":$post->id,\"title\":\"…\"}")]  →  [true, true]
 *     str_contains(html_entity_decode((string) Action::same(Actions::get('publish'), [], ['kind' => 'event'])), 'collective.php publish event --title="…"')  →  true
 *     Action::same(Actions::get('change_password'), [])->isEmpty()  →  true
 */
return function (Word $action, array $ids, array $values = []): Html {
    if ($action->inPerson || ! $action->can('do') && ! $action->relation) { return Html::raw(''); }
    $ideas = array_values(Idea::many(array_slice($ids, 0, 100)));
    if ($action->on === 'kind') { $values += ['kind' => 'post']; }
    $given = array_filter(array_intersect_key($values, array_flip([...(array) $action->takes, 'place', 'kind'])), static fn ($value) => is_scalar($value) && (string) $value !== '' && (string) $value !== '0');
    // What is needed; if nothing is, the first question as an example
    $fields = Action::fields($action, $ideas, $values);
    $asked = Command::missing($action, $ideas, $given) ?: array_slice(array_filter($fields, static fn ($field) => ! $field->computed && ! isset($given[$field->name])), 0, 1);
    // One example of a form in which each value is written: for a choice, one of its answers
    $say = static function (Field $field): mixed {
        if ($field->type()->is('span')) { return ['from' => '2030-05-01 14:00']; }
        $options = $field->type()->can('options') ? array_filter(array_map('strval', array_keys($field->options())), static fn ($one) => $one !== '') : [];
        $one = $field->type()->is('yes') ? true : ($options ? reset($options) : (string) ($field->example ?: '…'));
        return $field->type()->is('choices') ? [$one] : $one;
    };
    foreach ($asked as $name => $field) { $given[$name] = $say($field); }
    $isAlone = in_array($action->on, ['kind', 'nothing'], true);
    $about = $isAlone ? [] : ['about' => count($ids) === 1 ? reset($ids) : array_slice(array_values($ids), 0, 100)];
    $kind = $action->on === 'kind' ? [(string) $given['kind']] : [];
    return Api::same(Api::request("/do/$action->name", $about + $given), Command::spoken($action->name, $isAlone ? $kind : array_slice($ids, 0, 100), array_diff_key($given, $kind ? ['kind' => 0] : [])));
};
