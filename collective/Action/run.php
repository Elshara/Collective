<?php
namespace Collective;

/**
 * Does something: with one thing, with many, or without any. Returns an Outcome.
 *
 * Every change goes through here, whether somebody clicks a button, a program uses the API, an automation runs or the
 * assistant helps. For each thing: is it allowed? do it, keep it, write down how it was before, tell those who should know.
 *
 *     $a = make('post', ['title' => 'A'], ada()); $b = make('post', ['title' => 'B'], ben());
 *     $outcome = Action::run('pin', [$a, $b], [], ada());
 *     [$outcome->done, array_keys($outcome->refused)]  →  [[$a->id], [$b->id]]
 *     $a->pinned  →  true
 *     $outcome = Action::run('publish', null, ['kind' => 'post', 'text' => '<p>Hello</p>'], ben());
 *     [$outcome->made->person === ben()->id, $outcome->made->text]  →  [true, '<p>Hello</p>']
 *     Action::run('publish', null, ['kind' => 'event', 'title' => ''], ben())->problems['title']  →  'This is needed.'
 *     Action::run('nonsense', $a)  →  throws
 */
return function (string $name, Thing|array|null $about = null, array $values = [], ?Person $person = null, string $via = 'page'): Outcome {
    $action = Actions::find($name) ?? throw new Problem(t('This action does not exist.'), '', 404);
    $before = Person::current();
    $person ??= $before;
    $outcome = new Outcome($action);
    $ids = $about instanceof Thing ? [$about] : array_values(array_filter((array) $about));
    $most = (int) ($action->portion ?? 100);
    $rest = array_map(static fn ($one) => $one instanceof Thing ? $one->id : (int) $one, array_slice($ids, $most));
    $things = [];
    foreach (array_slice($ids, 0, $most) as $one) { $one instanceof Thing ? $things[$one->id] = $one : $missing[] = (int) $one; }
    $things += Thing::many($missing ?? []);
    foreach ($missing ?? [] as $id) { if (! isset($things[$id])) { $outcome->refused[$id] = t('It does not exist any more.'); } }
    Person::current($person);
    try {
        if ($action->limit && ! in_array('moderator', $person->rank(), true)) {
            [$count, $seconds] = $action->limit;
            if (Session::tooMany("do $name", "person $person->id", $count, $seconds)) { throw new Problem(t('That was very often. Please wait a little.'), '', 429); }
            Session::recordAttempt("do $name", "person $person->id");
        }
        $fields = Action::fields($action, $things, $values);
        if ($fields && $via !== 'bulk') { // the answers for the rest of many things have been read already
            [$read, $problems] = Form::read($fields, $values, $action->can('before') ? (array) $action->before(array_values($things), $values) : []);
            if ($problems) { $outcome->problems = $problems; $outcome->message = t('Please check what is marked.'); return $outcome; }
            $values = $read + array_intersect_key($values, array_flip((array) $action->takes)); // nothing that has not been checked
        }
        if ($action->on === 'nothing' || $action->on === 'kind') {
            if ($action->on === 'nothing' && ! $person->may($name)) { throw new Problem($person->id ? t('You are not allowed to do this.') : t('Please sign in first.'), '', $person->id ? 403 : 401); }
            Action::apply($action, null, $values, $outcome, $via);
        } elseif ($action->on === 'all') {
            // Acts on all things together: merging, putting in order
            foreach ($things as $id => $thing) { if (! Action::fits($action, $thing, $person)) { $outcome->refused[$id] = t('You are not allowed to do this.'); } }
            if ($outcome->refused || ! $things) { return $outcome; }
            Action::apply($action, array_values($things), $values, $outcome, $via);
        } else {
            foreach ($things as $id => $thing) {
                if (! Action::fits($action, $thing, $person)) { $outcome->refused[$id] = $person->id ? ($person->sees($thing) ? t('You are not allowed to do this.') : t('It does not exist any more.')) : t('Please sign in first.'); continue; }
                try { Action::apply($action, $thing, $values, $outcome, $via); }
                catch (Problem $problem) { if (count($things) === 1 && $problem->field !== '') { throw $problem; } $outcome->refused[$id] = $problem->getMessage(); }
            }
            if ($rest) { Job::add('act', ['action' => $name, 'things' => $rest, 'values' => $values, 'person' => $person->id, 'done' => count($outcome->done), 'refused' => count($outcome->refused)]); $outcome->later = count($rest); }
        }
        if ($outcome->message === '') { $outcome->message = Action::message($outcome); }
    } catch (Problem $problem) {
        if ($problem->field !== '') { $outcome->problems[$problem->field] = $problem->getMessage(); $outcome->message = $outcome->message ?: $problem->getMessage(); }
        else { if (! $outcome->refused) { $outcome->refused[0] = $problem->getMessage(); } $outcome->message = $problem->getMessage(); }
    } finally {
        Person::current($before);
    }
    return $outcome;
};
