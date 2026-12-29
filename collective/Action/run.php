<?php
namespace Collective;

/**
 * Does something: with one idea, with many, or without any. Returns an Outcome.
 *
 * Every change goes through here, whether somebody clicks a button, a program uses the API, an automation runs or the
 * assistant helps. For each idea: is it allowed? do it, keep it, write down how it was before, tell those who should know.
 *
 *     $a = make('post', ['title' => 'A'], ada()); $b = make('post', ['title' => 'B'], ben());
 *     $outcome = Action::run('pin', [$a, $b], [], ada());
 *     [$outcome->done, array_keys($outcome->refused)]  →  [[$a->id], [$b->id]]
 *     $a->pinned  →  true
 *     $outcome = Action::run('publish', null, ['kind' => 'post', 'text' => '<p>Hello</p>'], ben());
 *     [$outcome->made->person === ben()->id, $outcome->made->text]  →  [true, '<p>Hello</p>']
 *     Action::run('publish', null, ['kind' => 'event', 'title' => ''], ben())->problems['title']  →  'This is needed.'
 *     Action::run('nonsense', $a)  →  throws
 *
 * "step" says how to take it back. What has been done with many ideas at once is taken back at once.
 *
 *     $outcome = Action::run('delete', [$a, $b], [], cora()); Action::run('undo', null, ['step' => $outcome->step], cora());
 *     [$a->state, $b->state]  →  ['public', 'public']
 *
 * What can be switched on and off is on for all afterwards, and off only if it was on for all.
 *
 *     $c = make('post', ['title' => 'C'], ada()); Action::run('pin', [$a, $c], [], ada());
 *     [$a->pinned, $c->pinned]  →  [true, true]
 *     Action::run('pin', [$a, $c], [], ada());
 *     [$a->pinned, $c->pinned]  →  [null, null]
 */
return function (string $name, Idea|array|null $about = null, array $values = [], ?Person $person = null, string $via = 'page', bool $isRead = false): Outcome {
    $action = Action::known($name, $person) ?? throw new Problem(t('This action does not exist.'), '', 404);
    $before = Person::current();
    $person ??= $before;
    $outcome = new Outcome($action);
    $outcome->said = array_keys($values);
    $ids = $about instanceof Idea ? [$about] : array_values(array_filter((array) $about));
    $most = (int) ($action->portion ?? 100);
    $rest = array_map(static fn ($one) => $one instanceof Idea ? $one->id : (int) $one, array_slice($ids, $most));
    $ideas = [];
    foreach (array_slice($ids, 0, $most) as $one) { $one instanceof Idea ? $ideas[$one->id] = $one : $missing[] = (int) $one; }
    $ideas += Idea::many($missing ?? []);
    foreach ($missing ?? [] as $id) { if (! isset($ideas[$id])) { $outcome->refused[$id] = t('It does not exist any more.'); } }
    Person::current($person);
    try {
        if ($action->limit && ! in_array('moderator', $person->rank(), true)) {
            [$count, $seconds] = $action->limit;
            if (Session::tooMany("do $name", "person $person->id", $count, $seconds)) { throw new Problem(t('That was very often. Please wait a little.'), '', 429); }
            Session::recordAttempt("do $name", "person $person->id");
        }
        $fields = Action::fields($action, $ideas, $values);
        if ($fields && ! $isRead) { // the answers for the rest of many ideas have been read already
            [$read, $problems] = Form::read($fields, $values, $action->can('before') ? (array) $action->before(array_values($ideas), $values) : []);
            if ($problems) { $outcome->problems = $problems; $outcome->message = t('Please check what is marked.'); return $outcome; }
            $values = $read + array_intersect_key($values, array_flip((array) $action->takes)); // nothing that has not been checked
        }
        if (count($ideas) + count($rest) > 1 && ! $action->silent && ! str_contains($via, ' ')) { $via = Step::mark($via); }
        $outcome->via = $via;
        if ($action->on === 'nothing' || $action->on === 'kind') {
            if ($action->on === 'nothing' && ! $person->may($name)) { throw new Problem($person->id ? t('You are not allowed to do this.') : t('Please sign in first.'), '', $person->id ? 403 : 401); }
            Action::apply($action, null, $values, $outcome, $via);
        } elseif ($action->on === 'all') {
            // Acts on all ideas together: merging, putting in order
            foreach ($ideas as $id => $idea) { if (! Action::fits($action, $idea, $person, $values)) { $outcome->refused[$id] = Action::refusal($action, $idea, $person, $values); } }
            if ($outcome->refused || ! $ideas) { return $outcome; }
            Action::apply($action, array_values($ideas), $values, $outcome, $via);
        } else {
            // Something that can be switched on and off is on for all of them afterwards, or off if it was on for all
            if (count($ideas) + count($rest) > 1 && ! $fields && ($action->relation || $action->switch) && empty($values['state'])) { $values['state'] = array_filter($ideas, static fn ($idea) => ! Action::isOn($action, $idea)) ? 'on' : 'off'; }
            foreach ($ideas as $id => $idea) {
                if (! Action::fits($action, $idea, $person, $values)) { $outcome->refused[$id] = Action::refusal($action, $idea, $person, $values); continue; }
                try { Action::apply($action, $idea, $values, $outcome, $via); }
                catch (Problem $problem) { if (count($ideas) === 1 && $problem->field !== '') { throw $problem; } $outcome->refused[$id] = $problem->getMessage(); }
            }
            if ($rest) { Job::add('act', ['action' => $name, 'ideas' => $rest, 'values' => $values, 'person' => $person->id, 'via' => $via, 'done' => count($outcome->done), 'refused' => count($outcome->refused)]); $outcome->later = count($rest); }
            // What was said about the last one is not true for all
            if (count($ideas) > 1) { $outcome->message = ''; }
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
