<?php
namespace Collective;

/**
 * Returns everything that a format can hold besides its name: [options, chosen]. First what it has already, then what could be
 * added. What belongs to another question, such as who can see it, is not among it.
 *
 *     [$options, $has] = Kind::parts(Kinds::get('event'));
 *     [isset($options['cover']), in_array('cover', $has, true), isset($options['audience']), isset($options['new_lines'])]  →  [true, true, false, true]
 *     [$options, $has] = Kind::parts(null);
 *     [$has, isset($options['new_picture'])]  →  [['text'], true]
 */
return function (?Word $kind): array {
    $new = ['picture' => 'a picture', 'files' => 'pictures and files', 'span' => 'a time', 'spot' => 'a place', 'web' => 'a link', 'money' => 'a price', 'number' => 'a number', 'lines' => 'a list', 'person' => 'a person', 'yes' => 'yes or no'];
    // In a sentence, "a text" reads better than "What is on your mind?"
    $nouns = ['rich' => 'a text', 'plain' => 'a text', 'picture' => 'a picture', 'files' => 'pictures and files', 'span' => 'a time', 'spot' => 'a place', 'web' => 'a link', 'money' => 'a price', 'tags' => 'tags'];
    $options = $has = $types = [];
    if (! $kind) { $options['text'] = t('a text'); $has[] = 'text'; }
    foreach ($kind ? Kind::asIdea($kind->name)['fields'] : [] as $row) {
        if (in_array($row['name'], ['title', 'audience', 'language', 'place'], true) || ! empty($row['isNeeded'])) { $types[$row['type'] ?? ''] = true; continue; }
        $type = $row['type'] ?? '';
        $title = rtrim((string) ($row['title'] ?? $row['name']), '?');
        $options[$row['name']] = isset($nouns[$type]) && ! in_array(t($nouns[$type]), $options, true) ? t($nouns[$type]) : (Text::language() === 'en' ? lcfirst($title) : $title);
        if (empty($row['off'])) { $has[] = $row['name']; }
        $types[$row['type'] ?? ''] = true;
    }
    foreach ($new as $type => $title) { if (empty($types[$type])) { $options["new_$type"] = t($title); } }
    return [$options, $has];
};
