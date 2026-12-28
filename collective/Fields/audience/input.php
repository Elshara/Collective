<?php
namespace Collective;

/**
 * A list to choose who can see something. The first answer has no value of its own: it is what happens if nobody chooses.
 * That is everyone; or, for what is put into an album or another idea, those who can see that. Where it has to be chosen, nothing is
 * chosen before somebody does it.
 *
 *     $field = new Field('audience', ['type' => 'audience']);
 *     str_contains($field->input('everyone', 'audience'), '<option value="" selected>Everyone</option>')  →  true
 *     $album = make('album', ['title' => 'Summer']); $field = new Field('audience', ['type' => 'audience', 'holder' => $album->id]);
 *     $html = (string) $field->input('', 'audience');
 *     [str_contains($html, '<option value="" selected>Everyone who can see “Summer”</option>'), str_contains($html, '<option value="everyone">Everyone</option>')]  →  [true, true]
 *     str_contains($field->input('friends', 'audience'), '<option value="friends" selected>')  →  true
 *     $field = new Field('audience', ['type' => 'audience', 'required' => true]);
 *     str_contains($field->input('', 'audience'), '<option value="" selected>–</option><option value="everyone">Everyone</option>')  →  true
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    $options = $field->options();
    $value = is_scalar($value) ? (string) $value : '';
    $holder = $field->holder ? Idea::get((int) $field->holder) : null;
    if ($holder) { $options = ['' => t('Everyone who can see “{title}”', ['title' => $holder->headline(50)])] + $options; }
    elseif (! $field->options && ! $field->required) {
        $usual = (string) array_key_first($options);
        if ($value === $usual || $value === 'everyone') { $value = ''; }
        $options = ['' => $options[$usual]] + array_diff_key($options, [$usual => 0]);
    } elseif ($value === '') { $options = ['' => '–'] + $options; }
    if ($value !== '' && ! isset($options[$value])) { $options[$value] = View::nameOf('audience', $value); }
    return Html::select($attributes, array_map(static fn ($key, $title) => Html::option($title, ['value' => (string) $key, 'selected' => (string) $key === $value]), array_keys($options), $options));
};
