<?php
namespace Collective;

/**
 * Returns all that a column can stand for when ideas of a kind are imported: name => title, for a menu.
 *
 *     $fields = Formats::get('table')->fields('event');
 *     [$fields['title'], $fields['published'], $fields['time.from'], isset($fields['spot.latitude']), isset($fields['pinned'])]  →  ['Name', 'Date', 'When? Beginning', true, false]
 */
return function (string $kind, string ...$others): array {
    $fields = [];
    foreach (array_merge(...array_map(static fn ($one) => Field::asked($one), array_reverse([$kind, ...$others]))) as $name => $field) {
        $title = t((string) $field->title);
        $parts = (array) ($field->type()->parts ?? []);
        $fields[$name] = $title;
        foreach ($parts as $part => $of) { $fields["$name.$part"] = $title . ' ' . t($of); }
    }
    $more = ['title' => t('Title'), 'text' => t('Text'), 'summary' => t('Summary'), 'tags' => t('Tags'), 'published' => t('Date'), 'cover' => t('Address of a picture'), 'files' => t('Addresses of files'), 'person.name' => t('Name of the author'), 'person.email' => t('E-mail address of the author'), 'place' => t('Space'), 'inside' => t('Number of the album, folder or course'), 'more.position' => t('Position in it'), 'state' => t('State'), 'url' => t('Old address'), 'id' => t('Number'), 'kind' => t('What each line is'), 'about' => t('Address of what it answers')];
    if ($kind === 'person') { $more = ['email' => t('E-mail address'), 'name' => t('Name for signing in'), 'title' => t('Name')] + array_diff_key($more, ['person.name' => 1, 'person.email' => 1, 'place' => 1, 'cover' => 1, 'files' => 1, 'summary' => 1]); }
    return $fields + $more;
};
