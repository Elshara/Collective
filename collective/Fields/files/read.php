<?php
namespace Collective;

/**
 * Checks the files that have been sent or chosen before.
 *
 *     $field = new Field('files', ['type' => 'files', 'accept' => 'image']);
 *     $field->read(['sent' => '1'])  →  null
 *     $file = File::add(picture(), 'roses.png', ada());
 *     $field->read(['sent' => '1', ['id' => $file['id'], 'alt' => 'Red roses']], null)  →  throws
 *     Person::current(ada());
 *     $field->read(['sent' => '1', ['id' => $file['id'], 'alt' => 'Red roses']], null)[0]['alt']  →  'Red roses'
 *     $field->read(['sent' => '1', ['id' => $file['id'], 'drop' => '1']], null)  →  null
 */
return function (Field $field, mixed $sent, mixed $before = null): ?array {
    $had = [];
    foreach (File::list($before) as $file) { $had[$file['id'] ?? $file['url']] = $file; }
    $files = [];
    foreach (is_array($sent) ? $sent : (is_scalar($sent) && $sent !== '' ? [$sent] : []) as $key => $item) {
        if ($key === 'sent' || $key === 'id' || $key === 'alt') { continue; }
        $item = is_array($item) ? $item : ['id' => $item];
        $id = is_scalar($item['id'] ?? null) ? (string) $item['id'] : '';
        if ($id === '' || ! empty($item['drop'])) { continue; }
        $file = $had[$id] ?? File::own((int) $id) ?? throw new Problem(t('This file is not there any more. Please choose it again.'), $field->name);
        $alt = is_scalar($item['alt'] ?? null) ? trim(mb_substr(\Collective_Text::clean((string) $item['alt']), 0, 1500)) : ($file['alt'] ?? '');
        unset($file['alt']);
        $files[] = $file + ($alt === '' ? [] : ['alt' => $alt]);
    }
    foreach (File::sent($field->path ?? $field->name) as $entry) { $files[] = File::take($entry, Person::current()); }
    if (! $field->many && count($files) > 1) { $files = [end($files)]; }
    if (count($files) > (int) $field->most) { throw new Problem(t('These are too many files. {most} are enough.', ['most' => (int) $field->most]), $field->name); }
    foreach ($files as $file) { if (! File::fits($file, (string) $field->accept)) { throw new Problem(t('“{name}” is not a file of the right type.', ['name' => $file['name']]), $field->name); } }
    if (! $files) { return null; }
    return $field->many ? $files : $files[0];
};
