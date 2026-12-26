<?php
namespace Collective;

/**
 * The editor. Without JavaScript it is a text box in which Markdown, BBCode and HTML can be written.
 *
 *     str_contains((new Field('text', ['type' => 'rich']))->input('<p>Hello</p>', 'text'), '&lt;p&gt;Hello&lt;/p&gt;</textarea>')  →  true
 *     Person::current(ada());
 *     str_contains((new Field('text', ['type' => 'rich']))->input('<p>Hello</p>', 'text'), 'data-does="editor"')  →  true
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    // Visitors who have not joined yet write plain text; the editor needs to know who somebody is
    if (! Person::current()->id) { return Html::join([Html::textarea($attributes, ['rows' => $field->size === 'small' ? 3 : 8, 'maxlength' => $field->most, 'placeholder' => $field->example ? t($field->example) : null], is_array($value) ? (string) ($value['source'] ?? $value['html']) : (string) $value), Html::input(['type' => 'hidden', 'name' => $name . '_format', 'value' => 'auto'])]); }
    $format = is_array($value) ? $value['format'] : 'html';
    $source = is_array($value) ? (string) ($value['source'] ?? $value['html']) : (string) $value;
    return Html::div(['class' => ['editor', 'editor-' . ($field->size ?? 'middle')], 'data-does' => 'editor', 'data-size' => $field->size ?? 'middle', 'data-files' => $field->files === false ? null : 'yes', 'data-largest' => Uploads::largestFile(), 'data-part' => Uploads::partSize()],
        Html::textarea($attributes, ['rows' => ['small' => 3, 'large' => 18][$field->size ?? ''] ?? 8, 'maxlength' => $field->most, 'placeholder' => $field->example ? t($field->example) : null], $source),
        Html::div(['class' => 'editor-format'], Html::label(t('Written as'), ' ', Html::select(['name' => $name . '_format'],
            array_map(static fn ($id, $title) => Html::option(t($title), ['value' => $id, 'selected' => $id === $format]), ['auto', 'html', 'markdown', 'bbcode', 'plain'], ['Find out by itself', 'HTML', 'Markdown', 'BBCode', 'Text without formatting'])))));
};
