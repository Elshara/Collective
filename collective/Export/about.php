<?php
namespace Collective;

/**
 * Returns what the formats want to know about the whole.
 *
 *     $about = make('export', ['choice' => ['what' => 'mine']], ada())->about();
 *     [$about['title'], $about['network'], $about['address']]  →  ['Everything by Ada', 'Collective', 'https://network.example']
 */
return function (Export $export): array {
    $person = $export->author();
    $choice = (array) $export->choice;
    $origin = Request::origin();
    return ['title' => Export::title($person, $choice), 'network' => (string) Setting::get('name'), 'about' => t('Written on {date}', ['date' => Time::date((int) $export->began ?: time(), t('j F Y'))]), 'address' => $origin, 'self' => $origin, 'next' => null, 'hub' => null, 'thing' => null, 'person' => ($choice['what'] ?? 'mine') === 'mine' && ! isset($choice['ids']) && ! isset($choice['view']) ? $person : null,
        'by' => $person, 'isCopy' => true, 'settings' => ($choice['what'] ?? '') === 'network' ? Export::settings() : [], 'picture' => "$origin/icon?size=512", 'icon' => "$origin/icon?size=192", 'language' => Text::language(), 'changed' => (int) $export->began ?: time(), 'made' => (int) $export->began ?: time(), 'kinds' => array_values((array) ($choice['kinds'] ?? $choice['view']['kinds'] ?? [])),
        'answers' => ! empty($export->options['answers']), 'files' => ! empty($export->options['files']), 'mails' => ! empty($export->options['mails'])];
};
