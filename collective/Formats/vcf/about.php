<?php
namespace Collective;

/** Address books of phones and computers (vCard 3.0, which all of them understand). */
return ['title' => 'Contact', 'about' => 'For address books', 'icon' => 'contact', 'ending' => 'vcf', 'type' => 'text/vcard; charset=utf-8', 'for' => ['idea', 'export', 'import'], 'order' => 14, 'takes' => 'People from an address book', 'roles' => ['administrator'], 'isFile' => true, 'kinds' => ['person', 'space'],
    'item' => static function (Idea $idea, array $about): string {
        if (! in_array($idea->kind, ['person', 'space'], true)) { return ''; }
        $line = Formats::get('ics')->part('line');
        $sees = static fn (string $name) => isset(Field::all($idea->kind)[$name]) && Field::visible(Field::all($idea->kind)[$name], $idea) ? $idea->$name : null;
        $escape = static fn (string $text) => strtr($text, ['\\' => '\\\\', ';' => '\;', ',' => '\,', "\n" => '\n']);
        $names = explode(' ', $idea->title);
        $last = $idea->kind === 'person' && count($names) > 1 ? array_pop($names) : '';
        return "BEGIN:VCARD\r\nVERSION:3.0\r\n" . $line('FN', $idea->title) . $line('N', $idea->kind === 'person' ? $escape($last) . ';' . $escape(implode(' ', $names)) . ';;;' : $escape($idea->title) . ';;;;', false) . $line('NICKNAME', $idea->name)
            . ($idea->kind === 'space' ? $line('ORG', $idea->title) . "X-ABSHOWAS:COMPANY\r\n" : '') . $line('NOTE', Text::plain($idea->text) ?: $idea->summary) . $line('URL', $idea->url(true), false) . $line('URL', $sees('web'), false)
            . ($idea->picture === '' ? '' : $line('PHOTO;VALUE=URI', (str_starts_with($idea->picture, '/') ? Request::origin() : '') . $idea->picture, false)) . $line('BDAY', ($day = $sees('birthday')) ? gmdate('Y-m-d', (int) $day) : null, false)
            . ($sees('city') || $sees('country') ? $line('ADR', ';;;' . $escape((string) $sees('city')) . ';;;' . $escape(Text::plain(Field::all($idea->kind)['country']?->show($sees('country')) ?? '')), false) : '') . (isset($idea->spot['address']) ? $line('LABEL', (string) $idea->spot['address']) : '')
            . $line('CATEGORIES', implode(',', array_map($escape, $idea->tags())), false) . $line('UID', $idea->anchor(), false) . $line('REV', Time::iso($idea->changed ?: $idea->created), false) . "END:VCARD\r\n";
    }];
