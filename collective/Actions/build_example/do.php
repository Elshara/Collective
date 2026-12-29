<?php
namespace Collective;

/**
 * Does every step of an example that has not been done yet, with the answers that are suggested. All of it can be taken back with one press.
 *
 *     Kind::blank(); Person::current(olivia());
 *     $outcome = Action::run('build_example', null, ['example' => 'forum', 'sees' => 'everyone'], olivia());
 *     $page = Idea::get(Example::steps(Examples::get('forum'))['page']['made']);
 *     [$outcome->isGood(), $outcome->go === $page->url(), array_map(static fn ($one) => $one->kind, array_values($page->standing()))]  →  [true, true, ['text', 'action', 'view', 'view']]
 *     $topic = Kinds::get('own_topic');
 *     [$topic->display, $topic->sees, array_values(array_filter(Field::asked('own_topic'), static fn ($field) => $field->type()->is('choice')))[0]->ask]  →  ['index', 'everyone', 'What is it about?']
 *     Action::run('undo', null, ['step' => $outcome->step], olivia())->isGood()  →  true
 *     [Idea::get($page->id)->state, Kinds::exists('own_topic'), Find::kind('toolbar', [], olivia())->count()]  →  ['deleted', false, 0]
 *     Action::run('build_example', null, ['example' => 'forum', 'sees' => 'everyone'], ada())->isGood()  →  false
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
    $example = Example::find((string) ($values['example'] ?? ''), $person) ?? throw new Problem(t('There is no such example, or you are not allowed to build all of it.'), '', 404);
    $sees = (string) ($values['sees'] ?? 'members');
    $via = Step::mark('page');
    foreach (array_keys(Example::steps($example, $person)) as $name) {
        $step = Example::steps($example, $person)[$name]; // by now, what the steps before have made is known
        if ($step['state'] === 'done') { continue; }
        $draft = $step['state'] === 'begun' ? Idea::get($step['made']) : null;
        // What stands on a page is seen by those who see the page; everything else says who can see it
        $who = $step['do'] === 'shape' ? ['sees' => $sees, 'example' => $step['code']] : ($step['do'] === 'publish' && ! isset($step['also']['place']) ? ['audience' => $sees] : []);
        if ($draft && $who && $draft->audience === '') { $draft->audience = $sees; $draft->save(); }
        $done = $draft ? Action::run('release', $draft, [], $person, $via) : Action::run($step['do'], isset($step['about']) ? [(int) $step['about']] : null, $step['with'] + $step['also'] + $who, $person, $via);
        if (! $done->isGood()) { throw new Problem(t('{step}: {why}', ['step' => $step['title'], 'why' => implode(' ', $done->problems ?: $done->refused) ?: $done->message])); }
        Example::note($step['code'], is_string($done->result) ? $done->result : ($draft?->id ?? $done->made?->id ?? true), $person);
        $last = $step['code'];
    }
    $outcome->step = isset($last) ? $via : null;
    $outcome->go = Example::goes($last ?? "$example->name.");
    $outcome->message = t('“{title}” is finished. Everything can be changed at any time.', ['title' => t((string) $example->title)]);
};
