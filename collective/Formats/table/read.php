<?php
namespace Collective;

/**
 * Reads the lines of a table as ideas of a kind. $about: kind, sheet, columns [number => name of the field].
 *
 *     $file = file_called("Name,Start,End,Location,Tags,Author\nPicnic,2027-01-15 08:00,2027-01-15 09:00,Park,\"food, sun\",ada\n,,,,,\n", 'x.csv');
 *     $one = iterator_to_array(Formats::get('table')->read($file, ['kind' => 'event']), false)[0];
 *     [$one['kind'], $one['title'], $one['tags'], $one['person'], $one['values'], $one['format']]  →  ['event', 'Picnic', ['food', 'sun'], ['name' => 'ada'], ['time' => ['from' => '2027-01-15 08:00', 'to' => '2027-01-15 09:00'], 'spot' => ['address' => 'Park']], 'guess']
 *     iterator_to_array(Formats::get('table')->read($file, ['kind' => 'post', 'columns' => ['text', '', '', '', '', '']]), false)[0]['text']  →  'Picnic'
 *     $file = file_called("Name,Who does it?\nDig,\"'@ada, @ben\"\n", 'steps.csv');
 *     iterator_to_array(Formats::get('table')->read($file, ['kind' => 'step']), false)[0]['values']  →  ['helpers' => '@ada, @ben']
 */
return function (Archive $files, array $about = []): \Generator {
    $kind = (string) ($about['kind'] ?? 'article');
    $columns = $about['columns'] ?? array_column(Formats::get('table')->columns($files, ['kind' => $kind] + $about), 'field');
    $time = static fn (string $text): ?int => preg_match('/^\d{9,10}$/', $text) ? (int) $text : (preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4})(.*)$/', $text, $part) ? Time::read(sprintf('%s-%02d-%02d%s', $part[3], $part[2], $part[1], $part[4])) : Time::read($text));
    foreach (Formats::get('table')->rows($files, $about) as $n => $row) {
        if ($n === 0) { continue; }
        $one = ['kind' => $kind, 'format' => 'guess', 'values' => []];
        foreach ($columns as $c => $name) {
            $value = trim((string) ($row[$c] ?? ''));
            if ($name === '' || $name === null || $value === '') { continue; }
            // A sign that keeps spreadsheet programs from taking the cell for a formula
            $value = preg_replace("/^'(?=[=+@-])/", '', $value);
            // What a cell cannot hold otherwise is written like in a program
            if (in_array($value[0], ['{', '['], true) && is_array($list = json_decode($value, true))) { if (! str_contains($name, '.')) { $one['values'][$name] = $list; } continue; }
            [$first, $part] = explode('.', $name, 2) + [1 => ''];
            if ($first === 'values') { $one['values'][$part] = $value; }
            elseif ($first === 'person') { $one['person'][$part] = $value; }
            elseif ($first === 'tags') { $one['tags'] = array_values(array_filter(array_map(static fn ($tag) => trim($tag, " #\t"), preg_split('/[,;|]/', $value)))); }
            elseif (in_array($first, ['published', 'created', 'changed'], true)) { $one[$first] = $time($value); }
            elseif ($first === 'files') { foreach (preg_split('/[\s,;]+(?=https?:|$)/', $value) as $address) { if ($address !== '') { $one['files'][] = ['source' => $address]; } } }
            elseif ($first === 'state') { $one['state'] = in_array(mb_strtolower($value), ['draft', 'private', 'pending', 'entwurf', 'unpublished', 'hidden', '0', 'no', 'false'], true) ? 'draft' : 'public'; }
            elseif ($first === 'kind') { $one['kind'] = Kinds::exists($value) ? $value : $kind; }
            elseif ($first === 'audience') { $one['audience'] = $one['values']['audience'] = $value; }
            elseif ($first === 'about') { $one['about'] = preg_match('~#idea-(\d+)$~D', $value, $match) ? $match[1] : $value; }
            elseif ($first === 'more') { $one['more'][$part] = is_numeric($value) ? $value + 0 : $value; }
            elseif (in_array($first, ['id', 'url', 'title', 'text', 'summary', 'language', 'place', 'inside', 'cover', 'name', 'email'], true) && $part === '') { $one[$first] = $value; }
            elseif ($part !== '') { $one['values'][$first][$part] = $value; }
            else { $one['values'][$first] = $value; }
        }
        if (count(array_filter($one)) > 2) { yield $one + ['id' => $one['url'] ?? "row-$n"]; }
    }
};
