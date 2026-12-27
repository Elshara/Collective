<?php
namespace Collective;

/**
 * Says in a few words how some questions of a form are answered at the moment.
 *
 *     $fields = Field::list(['title' => [], 'size' => ['type' => 'choice', 'options' => ['s' => 'Small', 'l' => 'Large']], 'open' => ['type' => 'yes', 'title' => 'Open for all']]);
 *     Form::says($fields, ['title' => 'Roses', 'size' => 'l', 'open' => true])  →  'Roses · Large · Open for all'
 *     Form::says($fields, [])  →  ''
 */
return function (array $fields, array $values): string {
    $says = [];
    foreach ($fields as $name => $field) {
        $value = $values[$name] ?? null;
        if (in_array($value, [null, '', [], false], true) || $field->type()->is('hidden') || $field->type()->is('password')) { continue; }
        if ($field->type()->is('yes')) { $says[] = t((string) $field->title); continue; }
        if ($field->type()->is('files')) { $says[] = Text::count(count(File::list($value)), 'one file', '{n} files'); continue; }
        try { $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $field->show($value)), ENT_QUOTES | ENT_HTML5, 'UTF-8'))); } catch (\Throwable) { $text = is_scalar($value) ? (string) $value : ''; }
        if ($text !== '') { $says[] = mb_strlen($text) > 40 ? mb_substr($text, 0, 38) . ' …' : $text; }
    }
    return implode(' · ', array_slice($says, 0, 4)) . (count($says) > 4 ? ' …' : '');
};
