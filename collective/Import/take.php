<?php
namespace Collective;

/**
 * Makes a thing of a record, with its old dates and without telling anybody. Returns what has happened: made, replaced, same
 * (it is here already), left (the person does not want it, or it cannot be used), or waits (what it is about is not here).
 *
 *     $import = make('import', ['format' => 'rss', 'site' => 'old.example', 'options' => ['kinds' => ['post' => 'post', 'comment' => 'comment'], 'mine' => []]], ada());
 *     $import->take(['id' => '5', 'url' => 'https://old.example/roses', 'kind' => 'post', 'title' => 'Roses', 'text' => '<p>Red</p>', 'published' => 1556704800, 'state' => 'draft'])  →  'made'
 *     $post = $import->earlier('5');
 *     [$post->title, $post->text, $post->published, $post->state, $post->came === $import->id, $post->was]  →  ['Roses', '<p>Red</p>', 1556704800, 'draft', true, ['rss old.example 5', 'old.example/roses']]
 *     $import->take(['id' => '5', 'kind' => 'post', 'text' => 'New'])  →  'same'
 *     [$import->take(['id' => '7', 'kind' => 'comment', 'about' => '5', 'text' => 'Nice']), $import->take(['id' => '8', 'kind' => 'comment', 'about' => '6', 'text' => 'Nice']), $import->take(['id' => '9', 'kind' => 'letter', 'text' => 'Private'])]  →  ['made', 'waits', 'left']
 *     [$import->earlier('7')->parent === $post->id, (int) Db::value('SELECT COUNT(*) FROM {notice}')]  →  [true, 0]
 *     $import->options = ['again' => 'replace'] + $import->options;
 *     [$import->take(['id' => '5', 'kind' => 'post', 'title' => 'Tulips', 'text' => 'New']), $post->title, $post->state]  →  ['replaced', 'Tulips', 'draft']
 */
return function (Import $import, array $record): string {
    $record += ['id' => '', 'url' => '', 'person' => null, 'published' => null];
    $options = (array) $import->options;
    $kind = (string) ($options['kinds'][$record['kind']] ?? '');
    if ($kind === '') { return 'left'; }
    if ($kind === 'person') { return $import->member($record); }
    $old = $import->earlier((string) $record['id'], (string) $record['url']);
    if ($old && (($options['again'] ?? 'skip') === 'skip' || $old->state === 'deleted')) { return 'same'; }
    $writer = $import->writer($record['person']);
    if (! $writer) { return 'left'; }
    $parent = null;
    if ($kind === 'comment') {
        $parent = isset($record['about']) && $record['about'] !== '' ? $import->earlier((string) $record['about']) : null;
        if (! $parent) { return 'waits'; }
        if (! Thing::get($parent->root ?: $parent->id)?->word()->replies) { return 'left'; }
    }
    $isForAll = in_array('administrator', $import->author()->rank(), true);
    try {
        $thing = $old ?? Thing::make($kind, ['parent' => $parent->id ?? 0], $writer);
        $thing->set($import->fill($thing->kind, $record));
    } catch (Problem $problem) {
        $import->remark((string) (($record['title'] ?? '') ?: Text::excerpt((string) ($record['text'] ?? ''), 60) ?: $record['id']), $problem->getMessage());
        return 'left';
    }
    $place = $old || $parent || $kind === 'space' ? null : $import->where($record);
    if ($place) { $thing->place = $place->id; }
    elseif (! $old && ! $parent && ! empty($record['place']) && ($options['spaces'] ?? 'tags') === 'tags') { $thing->tags = array_values(array_unique([...(array) $thing->tags, mb_substr(Input::clean((string) (is_array($record['place']) ? $record['place']['title'] ?? '' : $record['place'])), 0, 100)])); }
    $thing->came = $import->id;
    $was = array_filter([(string) $record['id'] === '' ? '' : $import->key((string) $record['id'])]);
    foreach (array_filter([(string) $record['url'], ...(array) ($record['was'] ?? [])]) as $address) {
        $was[] = Import::was($address);
        // Whoever knows the old address finds the new page, if the network has moved here as a whole
        if ($isForAll && preg_match('~^https?://[^/]+(/.+)$~', $address, $match)) { $was[] = Import::was($match[1]); }
    }
    $thing->was = array_slice(array_values(array_unique([...$was, ...(array) $thing->was])), 0, 10);
    if (! $old) {
        $thing->published = (int) $record['published'] ?: time();
        $thing->created = (int) ($record['created'] ?? 0) ?: $thing->published;
        $thing->active = min(time(), $thing->published);
        $wish = ($options['audience'] ?? '') ?: 'everyone';
        // What only some could see before does not become public by accident
        if ($wish === 'everyone' && in_array($record['audience'] ?? '', ['members', 'followers', 'friends', 'me'], true)) { $wish = $record['audience']; }
        $thing->audience = $wish;
        $thing->state = ($record['state'] ?? 'public') === 'draft' || ! empty($options['drafts']) ? 'draft' : ($thing->published > time() ? 'scheduled' : 'public');
        if ($thing->state === 'public' && ! $parent && ! $import->author()->may('publish_directly', $thing)) { $thing->state = 'waiting'; }
    }
    $thing->save();
    if ($parent) { $import->touched[$parent->id] = $import->touched[$parent->root ?: $parent->id] = true; }
    if ($thing->place) { $import->touched[$thing->place] = true; }
    return $old ? 'replaced' : 'made';
};
