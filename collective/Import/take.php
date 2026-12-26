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
    // Members bring no other people with them, but what they have written about themselves
    if ($record['kind'] === 'person' && empty($options['kinds']['person'])) { $record['kind'] = 'profile'; }
    $kind = (string) ($options['kinds'][$record['kind']] ?? '');
    if ($kind === '') { return 'left'; }
    if ($other = ['person' => 'member', 'profile' => 'profile', 'link' => 'tie', 'settings' => 'settings'][$kind] ?? null) { return $import->$other($record); }
    $address = (string) strstr((string) $record['url'], '#', true);
    if ($address !== '') { $record['url'] = ''; } // a place on the page of something else
    $old = $import->earlier((string) $record['id'], (string) $record['url'], ...($kind === 'space' ? ["place $record[id]"] : [])) ?? $import->here($record);
    if ($old && (($options['again'] ?? 'skip') === 'skip' || $old->state === 'deleted')) { return 'same'; }
    if ($old && ! $import->author()->may('edit', $old)) { return 'left'; }
    $writer = $old ? $old->author() : $import->writer($record['person']);
    if (! $writer) { return 'left'; }
    if ($old) {
        try { return $import->change($old, $import->fill($old->kind, $record, $old)) ? 'replaced' : 'same'; }
        catch (Problem $problem) { $import->remark($old->headline(60), $problem->getMessage()); return 'left'; }
    }
    $parent = null;
    if ($kind === 'comment') {
        $parent = isset($record['about']) && $record['about'] !== '' ? $import->earlier((string) $record['about']) : null;
        // The comment that it answers may have been left out; then it stands under the thing itself
        if (! $parent && ! empty($record['isLast'])) { $parent = $import->earlier((string) ($record['root'] ?? ''), $address); }
        if (! $parent) { return 'waits'; }
        if (! Thing::get($parent->root ?: $parent->id)?->word()->replies) { return 'left'; }
    }
    $isForAll = in_array('administrator', $import->author()->rank(), true);
    try {
        $thing = Thing::make($kind, ['parent' => $parent->id ?? 0], $writer);
        $thing->set($import->fill($thing->kind, $record));
        if (($name = (string) ($record['name'] ?? '')) !== '' && ($thing->word()->named || in_array($kind, Words::KINDS, true)) && ! Thing::called($kind, $name)) { $thing->name = Text::slug($name) === '' ? $name : mb_substr($name, 0, 190); }
    } catch (Problem $problem) {
        $import->remark((string) (($record['title'] ?? '') ?: Text::excerpt((string) ($record['text'] ?? ''), 60) ?: $record['id']), $problem->getMessage());
        return 'left';
    }
    $holder = ! empty($record['inside']) ? $import->earlier((string) $record['inside']) : null;
    if ($holder && ! $holder->takes($kind)) { $holder = null; }
    $place = $holder ?? ($parent || $kind === 'space' ? null : $import->where($record));
    if ($place) { $thing->place = $place->id; }
    elseif (! $parent && ! empty($record['place']) && ($options['spaces'] ?? 'tags') === 'tags') { $thing->tags = array_values(array_unique([...(array) $thing->tags, mb_substr(Input::clean((string) (is_array($record['place']) ? $record['place']['title'] ?? '' : $record['place'])), 0, 100)])); }
    $thing->came = $import->id;
    if (! empty($record['more'])) { $import->more($thing, array_diff_key((array) $record['more'], ['solution' => 0])); }
    $was = array_filter([(string) $record['id'] === '' ? '' : $import->key((string) $record['id']), $kind === 'space' ? $import->key('place ' . $thing->title) : '']);
    foreach (array_filter([(string) $record['url'], ...(array) ($record['was'] ?? [])]) as $address) {
        $was[] = Import::was($address);
        // Whoever knows the old address finds the new page, if the network has moved here as a whole
        if ($isForAll && preg_match('~^https?://[^/]+(/.+)$~', $address, $match)) { $was[] = Import::was($match[1]); }
    }
    $thing->was = array_slice(array_values(array_unique([...$was, ...(array) $thing->was])), 0, 10);
    $thing->published = (int) $record['published'] ?: (in_array($record['state'] ?? 'public', ['draft', 'hidden'], true) ? 0 : time());
    $thing->created = (int) ($record['created'] ?? 0) ?: ($thing->published ?: time());
    $thing->active = min(time(), $thing->published ?: $thing->created);
    $wish = ($options['audience'] ?? '') ?: 'everyone';
    // What only some could see before does not become public by accident
    if ($wish === 'everyone' && ($was = (string) ($record['audience'] ?? 'everyone')) !== 'everyone') { $wish = in_array($was, ['members', 'followers', 'friends', 'people', 'buyers', 'me'], true) || $was === 'place' && $thing->place ? $was : 'me'; }
    // What the same people can see as the album around it follows that album from now on
    $thing->audience = $holder && $holder->audience === $wish ? '' : $wish;
    $state = (string) ($record['state'] ?? 'public');
    $thing->state = $state === 'draft' || ! empty($options['drafts']) ? 'draft' : ($thing->published > time() ? 'scheduled' : 'public');
    // What moderators have hidden, or have not looked at yet, stays with them; for others it is a draft
    if (in_array($state, ['hidden', 'waiting'], true)) { $thing->state = $isForAll ? $state : 'draft'; }
    if ($thing->state === 'public' && ! $parent && ! $import->author()->may('publish_directly', $thing)) { $thing->state = 'waiting'; }
    // A network that moves as a whole keeps its numbers, and with them its addresses, where they are free
    if ($isForAll && $import->format === 'json' && ctype_digit((string) $record['id']) && strlen((string) $record['id']) < 16 && ! Db::value('SELECT 1 FROM {thing} WHERE id = ?', [(int) $record['id']])) { $thing->wish = (int) $record['id']; }
    $thing->save();
    if ($parent) { $import->touched[$parent->id] = $import->touched[$parent->root ?: $parent->id] = true; }
    if ($thing->place) { $import->touched[$thing->place] = true; }
    return 'made';
};
