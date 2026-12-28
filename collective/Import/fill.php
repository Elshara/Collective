<?php
namespace Collective;

/**
 * Makes the values for the fields of a kind out of a record. Whatever does not fit into a field goes into the text.
 *
 *     $import = make('import', ['site' => 'old.example']); $import->archive = archive(['red.png' => file_get_contents(picture()), 'blue.png' => file_get_contents(picture(50, 50))]);
 *     $record = ['title' => 'Two roses', 'text' => 'Red & blue', 'format' => 'plain', 'tags' => ['Garden'], 'files' => [['source' => 'red.png'], ['source' => 'blue.png']]];
 *     $photo = $import->fill('photo', $record);
 *     [$photo['title'], $photo['image']['name'], $photo['tags'], preg_match('~^<p>Red &amp; blue</p><p><img src="[^"]+/blue\.png"~', $photo['text'])]  →  ['Two roses', 'red.png', ['Garden'], 1]
 *     $post = $import->fill('post', $record);
 *     [array_column($post['files'], 'name'), $post['text']]  →  [['red.png', 'blue.png'], '<p>Red &amp; blue</p>']
 *     $event = $import->fill('event', ['title' => 'Picnic', 'text' => '', 'values' => ['time' => ['from' => '2027-05-01 15:00'], 'spot' => 'Park 1', 'nonsense' => 5]]);
 *     [gmdate('j.n.Y', $event['time']['from']), $event['spot']['address'], isset($event['nonsense'])]  →  ['1.5.2027', 'Park 1', false]
 *     $step = $import->fill('step', ['title' => 'Dig', 'ends' => 1800000000, 'values' => ['helpers' => 'Ben, Nobody, @cora']]);
 *     [$step['ends'], $step['helpers'] === [ben()->id, cora()->id], count($import->remarks)]  →  [1800000000, true, 1]
 *     $import->fill('photo', ['title' => 'Nothing', 'text' => ''])  →  throws
 *     $import->fill('comment', ['title' => '', 'text' => '<p> </p>'])  →  throws
 */
return function (Import $import, string $kind, array $record): array {
    $record += ['title' => '', 'text' => '', 'summary' => '', 'tags' => [], 'files' => [], 'values' => [], 'base' => '', 'url' => ''];
    $fields = Field::asked($kind);
    $options = (array) $import->options;
    [$base, $from] = [(string) $record['base'], (string) $record['url']];
    $title = Input::clean((string) $record['title']);
    $import->shown = [];
    $values = [];
    $text = $import->text($record);
    if (($options['whose'] ?? 'mine') === 'others') {
        // What others have written is recommended, not copied: title, a few sentences, and the way there
        $text = (string) Html::p(Text::excerpt($record['summary'] !== '' ? $record['summary'] : $text, 300));
        $record['files'] = [];
        if (! isset($fields['web']) && $from !== '') { $text .= Html::p(Html::a($title !== '' ? $title : $from, ['href' => $from])); }
        $record['values'] = ['web' => $from] + (array) $record['values'];
    }
    $isEmpty = static fn (mixed $value): bool => in_array($value, [null, '', []], true);
    if (! empty($record['ends'])) { $record['values'] = (array) $record['values'] + ['ends' => $record['ends']]; }
    $files = ! empty($record['cover']) ? [['source' => (string) $record['cover'], 'field' => 'cover']] : [];
    foreach ((array) $record['values'] as $name => $value) {
        $field = $fields[$name] ?? null;
        if (! $field || $isEmpty($value)) { continue; }
        // What a button opens or changes may come later, and is looked for when everything is there: see settle.php
        if ($field->points && ! $field->type()->is('idea')) {
            $clean = static fn (mixed $one): mixed => is_bool($one) ? $one : (is_scalar($one) ? mb_substr(Input::clean((string) $one), 0, 200) : null);
            $values[$name] = is_array($value) ? array_values(array_filter(array_map($clean, $value), static fn ($one) => $one !== null && $one !== '')) : $clean($value);
            continue;
        }
        if ($field->type()->is('idea')) {
            if ($known = $import->meant($field, $value, $title !== '' ? $title : (string) ($record['id'] ?? '') . ' ')) { $values[$name] = $field->many ? $known : $known[0]; }
            continue;
        }
        if ($field->type()->is('files')) {
            foreach (Import::sources($value) as $one) { $files[] = $one + ['field' => $name]; }
            continue;
        }
        try { $values[$name] = $field->type()->is('rich') ? $import->text(['text' => (string) $value] + $record) : $field->read($value); }
        catch (Problem $problem) { $import->remark($title !== '' ? $title : (string) ($record['id'] ?? ''), t((string) $field->title) . ': ' . $problem->getMessage()); }
    }
    foreach ((array) $record['files'] as $file) { if (! isset($import->shown[$file['as'] ?? $file['source'] ?? ''])) { $files[] = $file; } }
    // Each file goes into the field that was meant for it, else into the first one that can hold it
    $rest = '';
    foreach ($files as $file) {
        $kept = $import->file($file, $base, $from);
        if (! $kept) { continue; }
        $wish = (string) ($file['field'] ?? '');
        $holders = array_filter($fields, static fn ($field) => $field->type()->is('files') && File::fits($kept, (string) $field->accept) && $field->applies($values + ['from' => 'file']));
        $hasMany = (bool) array_filter($holders, static fn ($field) => (bool) $field->many);
        uksort($holders, static fn ($a, $b) => [$b === $wish, (bool) $holders[$b]->required] <=> [$a === $wish, (bool) $holders[$a]->required]);
        foreach ($holders as $name => $field) {
            if ($field->many) { if (count($values[$name] ?? []) < (int) $field->most) { $values[$name][] = $kept; continue 2; } continue; }
            if ($isEmpty($values[$name] ?? null) && ($name === $wish || $field->required || ! $hasMany && ! isset($fields['files']))) { $values[$name] = $kept; continue 2; }
        }
        $rest .= str_starts_with($kept['type'], 'image/') ? Html::p(Html::img(['src' => $kept['url'], 'alt' => $kept['alt'] ?? '', 'width' => $kept['width'] ?? null, 'height' => $kept['height'] ?? null]))
            : (preg_match('~^(audio|video)/~', $kept['type'], $match) ? Html::{$match[1]}(['src' => $kept['url'], 'controls' => true]) : Html::p(Html::a($kept['name'], ['href' => $kept['url']])));
    }
    if ($title !== '' && ! isset($fields['title'])) { $text = Html::p(Html::strong($title)) . $text; }
    if ($record['summary'] !== '') {
        if (isset($fields['summary'])) { $values['summary'] = mb_substr(Text::plain((string) $record['summary']), 0, (int) ($fields['summary']->most ?: 500)); }
        elseif ($text === '') { $text = (string) Html::p(Text::plain((string) $record['summary'])); }
    }
    if (! Markup::isEmpty($text . $rest) && isset($fields['text'])) { $values['text'] = Markup::clean($text . $rest); }
    // A picture that has a field of its own may stand in the text; and pictures at the end of a post are its gallery
    foreach ($fields as $name => $field) {
        if (! $field->required || ! $field->type()->is('files') || ! $isEmpty($values[$name] ?? null) || $isEmpty($values['text'] ?? null) || ! $field->applies($values + ['from' => 'file'])) { continue; }
        if ($found = $import->lift((string) $values['text'], (string) $field->accept)) { [$values[$name], $values['text']] = $field->many ? [[$found[0]], $found[1]] : $found; }
    }
    if (isset($fields['files'], $fields['title']) && ! $fields['title']->required && $isEmpty($values['files'] ?? null)) {
        $gallery = [];
        while (count($gallery) < (int) ($fields['files']->most ?: 20) && ($found = $import->lift((string) ($values['text'] ?? ''), 'image/*', true))) { array_unshift($gallery, $found[0]); $values['text'] = $found[1]; }
        if ($gallery) { $values['files'] = $gallery; }
    }
    if (isset($fields['title'])) {
        if ($title === '' && $fields['title']->required) { $title = Text::excerpt($text, 80) ?: ucfirst(strtr(pathinfo((string) ($record['files'][0]['name'] ?? basename((string) ($record['files'][0]['source'] ?? ''))), PATHINFO_FILENAME), '-_', '  ')) ?: ($values['web'] ?? t('Without a title')); }
        $values['title'] = $title;
    }
    if (isset($fields['tags'])) { $values['tags'] = $fields['tags']->read(array_merge((array) $record['tags'], (array) ($options['tags'] ?? []))); }
    $language = strtolower(substr((string) ($record['language'] ?? ''), 0, 2));
    if ($language !== '' && isset($fields['language'])) { $values['language'] = $language; }
    foreach ($fields as $name => $field) {
        if (! $field->applies($values)) { unset($values[$name]); continue; }
        if (! $isEmpty($values[$name] ?? null)) { continue; }
        if ($name === 'text' && ! $isEmpty($values['title'] ?? null)) { continue; } // a title alone is little, but not nothing
        if ($field->points && ! empty($record['inside'])) { continue; } // a button on a page need not say on which formats it stands
        if ($field->required) { throw new Problem(t('Something is missing: {field}', ['field' => t((string) $field->title)])); }
        // What another network of this kind does not mention was not set there
        if ($field->default !== null && $import->format !== 'json') { $values[$name] = $field->default; }
        elseif ($field->needs && ! array_filter((array) $field->needs, static fn ($other) => ! $isEmpty($values[$other] ?? null))) { throw new Problem(t('There is nothing in it.')); }
    }
    return array_filter($values, static fn ($value) => ! $isEmpty($value));
};
