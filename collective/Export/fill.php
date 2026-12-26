<?php
namespace Collective;

/**
 * Writes one thing after the other. Comments of others stand behind what they are about, if they are wanted.
 *
 *     $post = make('post', ['title' => 'Roses'], ada()); Action::run('reply', $post, ['text' => 'Lovely'], ben());
 *     $with = Export::begin(ada(), ['what' => 'mine', 'kinds' => ['post']], 'json', ['answers' => true])->work(5);
 *     $without = Export::begin(ada(), ['what' => 'mine', 'kinds' => ['post']], 'json')->work(5);
 *     [$with->counts, $without->counts]  →  [['things' => 1, 'answers' => 1], ['things' => 1]]
 */
return function (Export $export, float $end): bool {
    $person = $export->author();
    $format = Formats::get((string) $export->format);
    $isPackage = $format->can('each');
    $about = $export->about();
    if (! $about['kinds']) { $about['kinds'] = array_keys(Export::kinds($person, (array) $export->choice)); }
    if ($export->at === null) {
        $export->at = 0;
        if ($isPackage) { if ($format->can('start')) { $format->start($export, $about); } }
        else { $export->add('', $format->begin($about)); }
    }
    $ids = array_keys($export->chosen);
    while ($part = array_slice($ids, (int) $export->at, 50)) {
        $things = Thing::warm(Thing::many($part));
        foreach ($part as $id) {
            $export->at = $export->done = $export->at + 1;
            $thing = $things[$id] ?? null;
            if (! $thing || ! Export::may($person, $thing) || $about['answers'] && $thing->parent && isset($export->chosen[$thing->root])) { continue; }
            $export->item($format, $thing, $about);
            if ($about['answers'] && $thing->replies && ! $thing->parent) {
                foreach (Thing::warm(Find::kind('comment', ['answers' => true, 'root' => $thing->id, 'sort' => 'oldest'])->things(1000)) as $answer) { $export->item($format, $answer, $about, true); }
            }
            if (microtime(true) > $end && $export->at < count($ids)) { return false; }
        }
        foreach ($part as $id) { Thing::known($id, false); }
    }
    if (! $isPackage) { $export->add('', $format->end(['n' => array_sum((array) $export->counts)] + $about)); }
    elseif ($format->can('close')) { $format->close($export, $about); }
    if (! $export->counts) { throw new Problem($ids ? t('This format has no use for what you have chosen. Please choose another one.') : t('There is nothing to take along yet.')); }
    return true;
};
