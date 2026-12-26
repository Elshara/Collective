<?php
namespace Collective;

/**
 * Begins to write the file. If that is quick, it is ready right away; otherwise the page shows how far it is.
 *
 *     $post = make('post', ['title' => 'Roses'], ada());
 *     $outcome = Action::run('export', null, ['format' => 'markdown', 'about' => (string) $post->id], ada());
 *     [$outcome->made->stage, $outcome->made->audience, $outcome->made->counts, $outcome->go === $outcome->made->url() . '?ready=1']  →  ['finished', 'me', ['things' => 1], true]
 *     Action::run('export', null, ['format' => 'json', 'what' => 'network'], ada())->isGood()  →  false
 *     Action::run('export', null, ['format' => 'json', 'what' => 'network', 'mails' => '1'], cora())->isGood()  →  true
 *     Db::value('SELECT action FROM {history} WHERE person = ? AND action = ?', [cora()->id, 'export'])  →  'export'
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): Thing {
    $choice = Export::choice($values);
    if (isset($choice['ids']) && ! $choice['ids']) { throw new Problem(t('Mark something first.')); }
    // Everybody has only a few copies here at the same time; the oldest one makes room
    foreach (array_slice(Db::column('SELECT id FROM {thing} WHERE kind = \'export\' AND person = ? ORDER BY id DESC', [$person->id]), 9) as $id) { $old = Thing::get((int) $id); if ($old instanceof Export && ! $old->every) { $old->clear(); $old->erase(); } }
    $export = Export::begin($person, $choice, (string) $values['format'], ['files' => (bool) ($values['files'] ?? true), 'answers' => (bool) ($values['answers'] ?? false), 'mails' => ! empty($values['mails'])], Work::every((string) ($values['every'] ?? '')) ? $values['every'] : null);
    $export->isWatched = true;
    $export->work(4);
    if ($export->stage === 'failed') { $problem = (string) $export->error; $export->clear(); $export->erase(); throw new Problem($problem, 'format'); }
    if ($export->stage === 'running') { Job::add('work', ['work' => $export->id], 20); }
    // Taking along what others have made is something the others may know about
    if (in_array($choice['what'] ?? '', ['network'], true) || str_starts_with($choice['what'] ?? '', 'place:')) { History::add($person, 'export', str_starts_with($choice['what'], 'place:') ? Thing::get((int) substr($choice['what'], 6)) : $export, null, null, 'page'); }
    $outcome->go = $export->url() . ($export->stage === 'finished' ? '?ready=1' : '');
    $outcome->message = $export->stage === 'finished' ? t('Your file is ready.') : t('The work has begun.');
    return $export;
};
