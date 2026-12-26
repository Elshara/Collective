<?php
namespace Collective;

/** Address books of phones and computers (vCard 3.0, which all of them understand). */
return ['title' => 'Contact', 'about' => 'For address books', 'icon' => 'contact', 'ending' => 'vcf', 'type' => 'text/vcard; charset=utf-8', 'for' => ['thing', 'export', 'import'], 'order' => 14, 'takes' => 'People from an address book', 'roles' => ['administrator'], 'isFile' => true, 'kinds' => ['person', 'space'],
    'item' => static function (Thing $thing, array $about): string {
        if (! in_array($thing->kind, ['person', 'space'], true)) { return ''; }
        $line = Formats::get('ics')->part('line');
        $sees = static fn (string $name) => isset(Field::all($thing->kind)[$name]) && Field::visible(Field::all($thing->kind)[$name], $thing) ? $thing->$name : null;
        $escape = static fn (string $text) => strtr($text, ['\\' => '\\\\', ';' => '\;', ',' => '\,', "\n" => '\n']);
        $names = explode(' ', $thing->title);
        $last = $thing->kind === 'person' && count($names) > 1 ? array_pop($names) : '';
        return "BEGIN:VCARD\r\nVERSION:3.0\r\n" . $line('FN', $thing->title) . $line('N', $thing->kind === 'person' ? $escape($last) . ';' . $escape(implode(' ', $names)) . ';;;' : $escape($thing->title) . ';;;;', false) . $line('NICKNAME', $thing->name)
            . ($thing->kind === 'space' ? $line('ORG', $thing->title) . "X-ABSHOWAS:COMPANY\r\n" : '') . $line('NOTE', Text::plain($thing->text) ?: $thing->summary) . $line('URL', $thing->url(true), false) . $line('URL', $sees('web'), false)
            . ($thing->picture === '' ? '' : $line('PHOTO;VALUE=URI', (str_starts_with($thing->picture, '/') ? Request::origin() : '') . $thing->picture, false)) . $line('BDAY', ($day = $sees('birthday')) ? gmdate('Y-m-d', (int) $day) : null, false)
            . ($sees('city') || $sees('country') ? $line('ADR', ';;;' . $escape((string) $sees('city')) . ';;;' . $escape(Text::plain(Field::all($thing->kind)['country']?->show($sees('country')) ?? '')), false) : '') . (isset($thing->spot['address']) ? $line('LABEL', (string) $thing->spot['address']) : '')
            . $line('CATEGORIES', implode(',', array_map($escape, $thing->tags())), false) . $line('UID', $thing->anchor(), false) . $line('REV', Time::iso($thing->changed ?: $thing->created), false) . "END:VCARD\r\n";
    }];
