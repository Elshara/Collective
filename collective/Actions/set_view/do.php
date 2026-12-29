<?php
namespace Collective;

/**
 * Keeps how somebody sees a list, and leads back to it. Members see it like this from now on; visitors have it in the address.
 *
 *     $outcome = Action::run('set_view', null, ['of' => '/photos', 'display' => 'table'], ada());
 *     [$outcome->go, ada()->usual]  →  ['/photos', ['/photos' => ['display' => 'table']]]
 *     Action::run('set_view', null, ['of' => '/photos', 'start' => 'me'], ada());
 *     ada()->starts  →  '/photos'
 *     Action::run('set_view', null, ['of' => '/photos?words=rose', 'shortcut' => 'My roses'], ada());
 *     array_column(ada()->shortcuts, 'address', 'title')  →  ['My roses' => '/photos?words=rose']
 *     Action::run('set_view', null, ['of' => '/photos', 'display' => 'table'], Person::guest())->go  →  '/photos?display=table'
 *     Action::run('set_view', null, ['of' => '/photos', 'display' => 'list'], olivia());
 *     Action::run('set_view', null, ['of' => '/photos', 'everyone' => '1'], olivia());
 *     [Setting::get('usual'), olivia()->usual ?: null]  →  [['/photos' => ['display' => 'list']], null]
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
    $view = View::at((string) ($values['of'] ?? '')) ?? throw new Problem(t('This page does not exist.'), '', 404);
    $path = rawurldecode((string) parse_url($view->path, PHP_URL_PATH));
    $how = Reader::find('Actions/set_view', 'how')($view, $values);
    $only = array_diff_key($view->chosen, ['display' => 0, 'sort' => 0, 'turn' => 0, 'group' => 0, 'size' => 0, 'page' => 0]);
    $plain = new View($view->facts, [], $view->path);
    if (! $person->id) { $outcome->go = $plain->address($how + $only); return; }
    $address = $outcome->go = $plain->address($only);
    $was = (array) Setting::get('usual', []);
    $start = (string) ($values['start'] ?? '');
    if ($person->may('configure')) {
        $now = array_filter([$path => empty($values['everyone']) ? [] : $how] + $was);
        Setting::change(['usual' => $now ?: null, 'start' => $start === 'everyone' ? $address : (Setting::get('start') === $address ? null : Setting::get('start'))], $outcome);
    }
    $step = Step::take(static function () use ($person, $path, $how, $values, $address, $start, $view) {
        $own = [$path => $how === (array) (((array) Setting::get('usual', []))[$path] ?? []) ? [] : $how] + (array) $person->usual;
        $person->usual = array_filter($own);
        $person->starts = $start === 'me' ? $address : ($person->starts === $address ? null : $person->starts);
        $name = trim((string) ($values['shortcut'] ?? ''));
        $others = array_values(array_filter((array) $person->shortcuts, static fn ($one) => $one['address'] !== $address));
        $person->shortcuts = $name === '' ? $others : array_slice([['title' => $name, 'address' => $address, 'icon' => (string) ($view->facts['icon'] ?? 'list-filter')], ...$others], 0, 40);
        $person->save();
    }, [$person]);
    [$old, $new] = Idea::diff($step->ideas[$person->id], Idea::copyOf($person));
    $outcome->step = $outcome->became ? History::add($person, 'set_view', null, $outcome->was, $outcome->became, $outcome->via) : ($old || $new ? History::add($person, 'set_view', $person, $old ?: null, $new ?: null, $outcome->via) : null);
    $outcome->message = $outcome->step ? t('Kept.') : '';
};
