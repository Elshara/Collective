<?php
namespace Collective;

/**
 * Returns the answers of a question as buttons, if there are only a few of them: pressing one is enough. Otherwise null.
 *
 *     $field = new Field('size', ['type' => 'choice', 'options' => ['s' => 'Small', 'l' => 'Large']]);
 *     substr_count(Wizard::ways($field), '<button')  →  2
 *     str_contains(Wizard::ways($field, 'l'), 'aria-current="true"')  →  true
 *     substr_count(Wizard::ways(new Field('talk', ['type' => 'yes'])), '<button')  →  2
 *     Wizard::ways(new Field('title', ['type' => 'line']))  →  null
 *     $html = (string) Wizard::ways(new Field('type', Field::answers()));
 *     [strpos($html, 'value="number"') < strpos($html, '<details'), strpos($html, 'value="emoji"') > strpos($html, '<details')]  →  [true, true]
 *
 * The answer that is there already gets the keyboard, so that one press keeps it: therefore it says itself what the question is.
 *
 *     $look = ['aria-labelledby' => 'a-title', 'aria-describedby' => 'a-help'];
 *     [str_contains(Wizard::ways($field = new Field('size', ['type' => 'choice', 'options' => ['s' => 'Small']]), 's', $look), 'aria-describedby="a-title a-help" data-first'), str_contains(Wizard::ways($field, null, $look), '<ul aria-labelledby="a-title" aria-describedby="a-help"')]  →  [true, true]
 *
 * The lists that there are can be chosen in the same way, and what has been kept stands first; here there are too many of them.
 *
 *     Wizard::ways(new Field('view', ['type' => 'view']))  →  null
 *
 * So can conditions, as sentences.
 *
 *     $field = new Field('where', ['type' => 'conditions', 'among' => Field::list(['sold' => ['type' => 'yes', 'title' => 'Sold']])]);
 *     [substr_count(Wizard::ways($field), 'name="where[ready]"'), str_contains(Wizard::ways($field), 'Sold is “Yes”')]  →  [2, true]
 */
return function (Field $field, mixed $value = null, array $look = [], bool $isInSentence = false, string $now = 'as it is now'): ?Html {
    $type = $field->type();
    if ($type->is('yes')) { $options = ['1' => t('Yes')] + ($field->required ? [] : ['' => t('No')]); $value = $value === null ? null : (string) (int) (bool) $value; $value = $value === '0' ? '' : $value; }
    elseif ($type->is('choice') && ! $type->is('choices') && $type->can('options') && ! $field->grows && ! $field->many) { $options = array_diff_key($field->options(), ['' => 0]); }
    elseif ($type->is('view') || $type->is('conditions')) {
        $options = $type->is('view') ? $field->options() : $field->ready();
        if (! $options) { return null; }
        if ($value) { $options = [$kept = (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) => $field->text($value)] + $options; $value = $kept; }
    }
    else { return null; }
    // What is rare is folded, unless it is the answer now
    $rare = array_diff_key(array_intersect_key($options, array_flip((array) $field->rare)), is_scalar($value) ? [(string) $value => 0] : []);
    $usual = array_diff_key($options, $rare);
    if (! $usual || count($usual) > ($field->icons ? 24 : 12)) { return null; }
    $says = array_filter([$look['aria-labelledby'] ?? '', $look['aria-describedby'] ?? '']);
    $hasNow = $says && is_scalar($value) && isset($usual[(string) $value]);
    if ($hasNow) { $look = array_diff_key($look, ['aria-labelledby' => 0, 'aria-describedby' => 0]); }
    $list = static fn (array $options, array $look) => Html::ul($look + ['class' => 'ask-ways'], array_map(static function ($key, $title) use ($field, $type, $value, $isInSentence, $now, $says, $hasNow) {
        if ($isInSentence) { $title = mb_strtoupper(mb_substr((string) $title, 0, 1)) . mb_substr((string) $title, 1); }
        $isNow = is_scalar($value) && (string) $key === (string) $value;
        $more = isset($field->explains[$key]) ? t((string) $field->explains[$key]) : '';
        return Html::li(Html::button(['name' => $field->name . ($type->is('conditions') ? '[ready]' : ''), 'value' => (string) $key, 'class' => 'way', 'aria-current' => $isNow ? 'true' : null, 'aria-describedby' => $isNow && $hasNow ? implode(' ', $says) : null, 'data-first' => $isNow && $hasNow], isset($field->icons[$key]) ? Icon::show((string) $field->icons[$key]) : null,
            Html::span(Html::b((string) $title), $more !== '' ? [' ', Html::small($more)] : null, $isNow ? [' ', Html::small(t($now), ['class' => 'is-now'])] : null)));
    }, array_keys($options), $options));
    return $rare ? Html::div($list($usual, $look), Html::details(['class' => 'more'], Html::summary(t('More of them')), $list($rare, []))) : $list($usual, $look);
};
