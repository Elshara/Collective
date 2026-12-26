<?php
namespace Collective;

/**
 * A field for choosing files, with those that are there already. Each can have a description for people who cannot see it.
 *
 *     $field = new Field('files', ['type' => 'files', 'accept' => 'image']);
 *     str_contains($field->input(null, 'files'), '<input type="file" name="upload_files[]" multiple accept="image/*"')  →  true
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    $id = $attributes['id'] ?? Field::id($name);
    $accept = implode(',', array_map(static fn ($type) => in_array($type, ['image', 'video', 'audio'], true) ? "$type/*" : $type, array_filter(explode(',', (string) $field->accept))));
    $files = File::list($value);
    return Html::div(['class' => ['files-input', $field->many ? 'many' : 'one'], 'data-does' => 'files', 'data-name' => $name, 'data-most' => $field->many ? $field->most : 1, 'data-plain' => $field->describes === false ? 'yes' : null, 'data-largest' => Uploads::largestFile(), 'data-part' => Uploads::partSize()],
        Html::input(['type' => 'hidden', 'name' => $name . '[sent]', 'value' => '1']),
        Html::ol(['class' => 'files-chosen'], array_map(static fn ($file, $n) => Html::li(['class' => 'files-item'],
            Html::input(['type' => 'hidden', 'name' => "{$name}[$n][id]", 'value' => $file['id'] ?? $file['url']]), File::thumbnail($file), Html::span($file['name'] ?? '', ['class' => 'files-name']),
            $field->describes === false ? null : Html::label(Html::span(t('Description for people who cannot see it')), Html::input(['type' => 'text', 'name' => "{$name}[$n][alt]", 'value' => $file['alt'] ?? '', 'maxlength' => 1500])),
            Html::label(['class' => 'tick'], Html::input(['type' => 'checkbox', 'name' => "{$name}[$n][drop]", 'value' => '1']), ' ', t('Remove'))), $files, array_keys($files))),
        Html::label(['class' => 'files-choose'], Icon::show($field->icon), ' ', Html::span($field->many ? t('Choose files') : ($files ? t('Choose another file') : t('Choose a file'))),
            Html::input(['type' => 'file', 'name' => 'upload_' . trim(preg_replace('/\W+/', '_', $name), '_') . '[]', 'multiple' => (bool) $field->many, 'accept' => $accept ?: null, 'id' => "$id-file"])));
};
