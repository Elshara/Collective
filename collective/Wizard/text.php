<?php
namespace Collective;

/**
 * Returns a value in a few words, for the list of what has been said.
 *
 *     Wizard::text(new Field('title', ['type' => 'line']), 'Roses')  →  'Roses'
 *     Wizard::text(new Field('talk', ['type' => 'yes']), true)  →  'Yes'
 *     Wizard::text(new Field('code', ['type' => 'password']), 'secret')  →  '…'
 *     Wizard::text(new Field('files', ['type' => 'files']), [['name' => 'a.png', 'url' => '/files/a.png'], ['name' => 'b.png', 'url' => '/files/b.png']])  →  '2 files'
 */
return function (Field $field, mixed $value): string {
    if ($field->type()->is('password')) { return '…'; }
    if ($field->type()->is('files')) { return Text::count(count($files = File::list($value)), (string) (($files[0]['alt'] ?? '') ?: ($files[0]['name'] ?? t('one file'))), '{n} files'); }
    $text = (string) $field->text($value);
    // Rows are lines; here they stand one after the other
    if ($field->type()->is('rows')) { $text = strtr($text, ["\n" => str_contains($text, ', ') ? '; ' : ', ']); }
    return Text::excerpt(htmlspecialchars($text), 120);
};
