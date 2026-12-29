<?php
namespace Collective;

/**
 * Returns the steps of an example as they are for somebody: name => step, with its number (n of all), what comes of it (title, icon), what has been made (made),
 * how it is (state: "done", "begun", "open", or "waits" for the steps in "waits") and where it is done (address).
 *
 *     Kind::blank(); Person::current(olivia());
 *     $steps = Example::steps(Examples::get('forum'));
 *     [array_key_first($steps), $steps['topic']['state'], $steps['topic']['title'], $steps['topic']['address']]  →  ['topic', 'open', 'Format: Topic', '/do/shape?example=forum.topic']
 *     [$steps['list']['state'], $steps['list']['waits'], $steps['list']['address']]  →  ['waits', ['page', 'topic'], null]
 *
 * What has been made is known afterwards by its name, and what has been deleted can be made again.
 *
 *     $made = Action::run('shape', null, ['title' => 'Topic', 'like' => 'post', 'sees' => 'everyone'], olivia())->made; Example::note('forum.topic', $made->id);
 *     $steps = Example::steps(Examples::get('forum'));
 *     [$steps['topic']['state'], $steps['topic']['made'], $steps['about']['state'], $steps['about']['also']['kind']]  →  ['done', $made->id, 'open', $made->name]
 *     Action::run('delete', $made, [], olivia());
 *     Example::steps(Examples::get('forum'))['topic']['state']  →  'open'
 *
 * What is called like something that is there already gets a number.
 *
 *     Kind::take(Kinds::get('topic'), olivia());
 *     Example::steps(Examples::get('forum'))['topic']['title']  →  'Format: Topic 2'
 */
return function (Word $example, ?Person $person = null): array {
    $person ??= Person::current();
    $noted = (array) (((array) $person->_examples)[$example->name] ?? []);
    $steps = array_filter($example->steps(), static fn ($step) => $step['if'] ?? true);
    $there = $done = [];
    $n = 0;
    foreach ($steps as $name => $step) {
        $step += ['with' => [], 'also' => [], 'why' => '', 'because' => []];
        $waits = array_values(array_diff(Example::needs($step), array_keys($there)));
        $step = array_replace($step, array_filter(['about' => Example::fill($step['about'] ?? null, $there)]), ['with' => Example::fill($step['with'], $there), 'also' => Example::fill($step['also'], $there)]);
        if ($step['do'] === 'shape' && isset($step['with']['title'])) { for ([$title, $more] = [$step['with']['title'], 1]; Kind::nameFor($step['with']['title']) === null; ) { $step['with']['title'] = "$title " . ++$more; } }
        $is = $waits ? null : ($noted[$name] ?? null);
        $idea = is_int($is) ? Idea::get($is) : null;
        if (is_int($is) && (! $idea || $idea->state === 'deleted' || ! $person->sees($idea)) || is_string($is) && ! Field::found(Kind::asIdea((string) $step['also']['kind'])['fields'], $is)) { [$is, $idea] = [null, null]; }
        if ($is !== null) { $there[$name] = $idea?->kind === 'kind' ? $idea->name : $is; }
        $state = $waits ? 'waits' : ($is === null ? 'open' : ($idea?->state === 'draft' ? 'begun' : 'done'));
        [$title, $icon] = Example::called($idea ? ['with' => ['title' => $idea->headline(60)]] + $step : $step);
        // What the action has to know from the beginning; everything else comes with the example
        $known = array_filter(['about' => $step['about'] ?? null] + array_intersect_key($step['also'], array_flip([...(array) Actions::get($step['do'])->takes, 'place'])), static fn ($value) => is_scalar($value) && $value !== '');
        $steps[$name] = ['code' => "$example->name.$name", 'n' => ++$n, 'all' => count($steps), 'title' => $title, 'icon' => $icon, 'made' => $is, 'state' => $state, 'waits' => $waits,
            'address' => match ($state) { 'waits' => null, 'begun' => "/do/edit?about=$idea->id", default => "/do/$step[do]?" . http_build_query($known + ['example' => "$example->name.$name"], '', '&', PHP_QUERY_RFC3986) }] + $step;
    }
    return $steps;
};
