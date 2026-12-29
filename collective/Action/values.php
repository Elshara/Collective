<?php
namespace Collective;

/**
 * Describes every value that an action can change as an entry of a menu: what it is called, how it is now, and the address of its question, which is asked by
 * itself.
 *
 *     $post = make('post', ['title' => 'Tea', 'tags' => ['green']], ada());
 *     Person::current(ada());
 *     $values = Action::values(Actions::get('edit'), $post);
 *     [$values['title']['is'], $values['tags']['is'], $values['title']['address']]  →  ['Tea', 'green', "/do/edit?about=$post->id&step=title&_alone=1"]
 *     array_keys(Action::values(Actions::get('edit'), $post, [], ['title']))  →  ['title']
 *
 * What is one of a few answers can be chosen in the menu itself, and what is yes or no is ticked there. Where an answer needs an explanation, such as who can
 * see something, it is a question like the others:
 *
 *     $mine = Action::values(Actions::get('shape_me'));
 *     array_column($mine['tone']['holds'], 'isNow', 'title')  →  ['As my device does' => true, 'Light' => false, 'Dark' => false]
 *     [$mine['tone']['holds'][2]['address'], $mine['tone']['holds'][2]['sends']]  →  ['/do/shape_me', ['tone' => 'dark', '_alone' => 1]]
 *     isset($values['audience']['holds'])  →  false
 */
return function (Word $action, ?Idea $idea = null, array $given = [], array $only = []): array {
    $wizard = Wizard::of($action, $idea ? [$idea] : [], $given);
    [$fields, $values] = $wizard->read();
    $known = ($idea ? ['about' => $idea->id] : []) + $given;
    $entries = [];
    foreach ($only ? array_intersect_key($fields, array_flip($only)) : $fields as $name => $field) {
        if ($field->isFixed) { continue; } // its format says it already
        [$type, $value] = [$field->type(), $values[$name] ?? null];
        $isThere = ! in_array($value, [null, '', []], true);
        $sends = static fn (string $answer) => ['address' => "/do/$action->name", 'sends' => $known + [$name => $answer, '_alone' => 1]];
        $is = $isThere ? Wizard::text($field, $value) : ($field->without ? t((string) $field->without) : '');
        // “What is on your mind?” is a good question, and no good name for what has been answered
        $title = $name === 'text' && str_ends_with((string) $field->title, '?') ? t('Text') : t((string) ($field->title ?? $name));
        $entry = ['key' => ($idea ? 'deed' : 'do') . ":$action->name?" . http_build_query(array_diff_key($given, ['of' => 0]) + ['step' => $name], '', '&', PHP_QUERY_RFC3986), 'title' => $title, 'icon' => (string) ($field->icon ?: $type->icon), 'says' => t((string) $field->help), 'also' => t((string) $field->ask), 'isRare' => $field->folds() !== ''];
        // Who can see something needs its explanation: that is asked, and not chosen in passing
        $isShort = ! $field->grows && ! $field->many && ! ($field->explains && $field->question !== 'how');
        if ($type->is('yes') && $isShort) { $entries[$name] = $entry + ['isOn' => (bool) $value] + $sends($value ? '' : '1'); continue; }
        $options = $isShort && $type->is('choice') && ! $type->is('choices') && $type->can('options') ? array_diff_key($field->options(), ['' => 0]) : [];
        if (count($options) > 1 && count($options) <= 12) {
            if (! $field->required && ($field->without || in_array($field->default, [null, '', []], true))) { $options += ['' => t((string) ($field->without ?? 'None of them'))]; }
            $entries[$name] = $entry + ['is' => Text::excerpt(htmlspecialchars($is), 40), 'holds' => array_map(static fn ($key, $title) => ['title' => mb_strtoupper(mb_substr((string) $title, 0, 1)) . mb_substr((string) $title, 1), 'icon' => (string) ($field->icons[$key] ?? ''), 'says' => t((string) ($field->explains[$key] ?? '')), 'isNow' => (string) $key === (is_scalar($value) ? (string) $value : '')] + $sends((string) $key), array_keys($options), $options)];
            continue;
        }
        $entries[$name] = $entry + ['is' => Text::excerpt(htmlspecialchars($is), 40), 'address' => "/do/$action->name?" . http_build_query($known + ['step' => $name, '_alone' => 1], '', '&', PHP_QUERY_RFC3986), 'asks' => true];
    }
    return $entries;
};
