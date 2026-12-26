<?php
namespace Collective;

/**
 * Returns how the value of a field is shown as a title: the name of a person, of a kind, of a choice.
 *
 *     View::nameOf('person', (string) ada()->id)  →  'Ada'
 *     View::nameOf('kind', 'photo')  →  'Photos'
 *     View::nameOf('state', 'draft')  →  'Draft'
 *     View::nameOf('city', 'Rome')  →  'Rome'
 */
return function (string $field, string $value, array $kinds = []): string {
    if (in_array($field, ['person', 'place', 'circle'], true)) { return ctype_digit($value) ? (Thing::get((int) $value)?->headline(80) ?? ($value === '0' ? t('Nowhere') : t('Somebody'))) : $value; }
    if ($field === 'kind') { return t(Kinds::find($value)?->plural ?? $value); }
    if ($field === 'state') { return t(['draft' => 'Draft', 'waiting' => 'Waiting for approval', 'scheduled' => 'Scheduled', 'public' => 'Published', 'hidden' => 'Hidden', 'away' => 'Not shown, like what it is in', 'deleted' => 'Deleted'][$value] ?? $value); }
    foreach ($kinds ?: array_keys(Kinds::all()) as $kind) {
        $of = Field::all($kind)[$field] ?? null;
        if (! $of) { continue; }
        if ($of->type()->is('yes')) { return $value ? t((string) $of->title) : t('Not: {title}', ['title' => t((string) $of->title)]); }
        if ($of->type()->is('choice') || $of->type()->is('choices')) { return (string) ($of->options()[$value] ?? $value); }
        if ($of->type()->is('moment') && is_numeric($value)) { return Time::date((int) $value, t('j F Y')); }
        break;
    }
    return $value;
};
