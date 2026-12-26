<?php
namespace Collective;

/**
 * Reads the people in an address book.
 *
 *     $file = file_called("BEGIN:VCARD\nVERSION:3.0\nN:Lovelace;Ada;;;\nFN:Ada Lovelace\nEMAIL;TYPE=HOME:ada@x.example\nNOTE:Writes\\nprograms\nURL:https://ada.example\nBDAY:1815-12-10\nADR;TYPE=HOME:;;Street 1;London;;;United Kingdom\nCATEGORIES:maths,friends\nEND:VCARD\nBEGIN:VCARD\nN:Boole;George\nEND:VCARD\n", 'x.vcf');
 *     [$one, $two] = iterator_to_array(Formats::get('vcf')->read($file), false);
 *     [$one['title'], $one['email'], $one['text'], $one['tags'], $one['values']]  →  ['Ada Lovelace', 'ada@x.example', "Writes\nprograms", ['maths', 'friends'], ['web' => 'https://ada.example', 'birthday' => '1815-12-10', 'city' => 'London', 'country' => 'GB']]
 *     $two['title']  →  'George Boole'
 */
return function (Archive $files): \Generator {
    $one = null;
    foreach (Formats::get('ics')->lines($files) as [$name, $facts, $value]) {
        if ($name === 'BEGIN') { $one = ['kind' => 'person', 'title' => '', 'values' => []]; continue; }
        if (! $one) { continue; }
        $value = trim($value);
        if ($name === 'END') { if ($one['title'] !== '' || isset($one['email'])) { yield $one + ['id' => $one['email'] ?? $one['title']]; } $one = null; }
        elseif ($value === '') { continue; }
        elseif ($name === 'FN') { $one['title'] = $value; }
        elseif ($name === 'N') { $part = explode(';', $value); if ($one['title'] === '') { $one['title'] = trim(($part[1] ?? '') . ' ' . $part[0]); } }
        elseif ($name === 'NICKNAME') { $one['name'] = $value; }
        elseif ($name === 'EMAIL') { $one['email'] ??= mb_strtolower(preg_replace('/^mailto:/i', '', $value)); }
        elseif ($name === 'NOTE') { $one['text'] = $value; $one['format'] = 'plain'; }
        elseif ($name === 'UID') { $one['id'] = $value; }
        elseif ($name === 'URL') { $one['values']['web'] ??= $value; }
        elseif ($name === 'BDAY') { if (preg_match('/^(\d{4})-?(\d\d)-?(\d\d)/', $value, $part)) { $one['values']['birthday'] = "$part[1]-$part[2]-$part[3]"; } }
        elseif ($name === 'CATEGORIES') { $one['tags'] = array_map('trim', explode(',', $value)); }
        elseif ($name === 'ADR') { $part = explode(';', $value); if (($part[3] ?? '') !== '') { $one['values']['city'] ??= $part[3]; } if (($part[6] ?? '') !== '' && ($code = Text::country($part[6]))) { $one['values']['country'] ??= $code; } }
        elseif ($name === 'PHOTO') {
            if (preg_match('~^https?://~', $value)) { $one['files'] = [['source' => $value, 'field' => 'avatar']]; }
            elseif (preg_match('~^data:image/(\w+);base64,~', $value, $part)) { $one['files'] = [['data' => (string) base64_decode(substr($value, strlen($part[0])), true), 'name' => "photo.$part[1]", 'field' => 'avatar']]; }
            elseif (isset($facts['ENCODING']) && ($data = base64_decode(preg_replace('/\s+/', '', $value), true))) { $one['files'] = [['data' => $data, 'name' => 'photo.' . (strtolower($facts['TYPE'] ?? '') === 'png' ? 'png' : 'jpg'), 'field' => 'avatar']]; }
        }
    }
};
