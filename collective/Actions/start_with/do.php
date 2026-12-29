<?php
namespace Collective;

/**
 * Makes a page or a list the one that everybody sees first, or only the person who chooses it, or takes that away again.
 *
 *     $page = make('page', ['title' => 'Welcome'], olivia());
 *     $for = static fn (string $whom, Person $person) => Action::run('start_with', $page, ['for' => $whom], $person)->isGood();
 *     [$for('everyone', olivia()), Setting::get('start') === $page->url(), Home::first(ben())->title]  →  [true, true, 'Welcome']
 *     [$for('everyone', ada()), $for('me', ada()), Idea::get(ada()->id)->starts === $page->url()]  →  [false, true, true]
 *     Action::run('start_with', make('page', ['title' => 'Plans', 'audience' => 'members'], olivia()), ['for' => 'everyone'], olivia())->message  →  'It is the first page now. Members can see it.'
 *     Setting::set('start', $page->url());
 *     [$for('nobody', olivia()), Setting::get('start') ?: '', Action::run('undo', null, ['step' => 'last'], olivia())->isGood(), Setting::get('start') === $page->url()]  →  [true, '', true, true]
 */
return function (Idea $idea, array $values, Person $person, Outcome $outcome): void {
    $address = $idea->url();
    $for = (string) $values['for'];
    if ($person->may('configure') && ($for === 'everyone' || $for === 'nobody' && Setting::get('start') === $address)) { Setting::change(['start' => $for === 'everyone' ? $address : null], $outcome); }
    // With a first page of one's own, one would not see the one for everybody
    $starts = $for === 'me' ? $address : ($for === 'everyone' || $person->starts === $address ? null : $person->starts);
    $step = Step::take(static function () use ($person, $starts) { $person->starts = $starts; $person->save(); }, [$person]);
    [$old, $new] = Idea::diff($step->ideas[$person->id], Idea::copyOf($person));
    $outcome->step = $outcome->became || $outcome->was ? History::add($person, 'start_with', null, $outcome->was, $outcome->became, $outcome->via) : ($old || $new ? History::add($person, 'start_with', $person, $old ?: null, $new ?: null, $outcome->via) : null);
    // Whoever may not see it sees a blank page; visitors are asked whether they want to join
    $outcome->message = $for === 'everyone' ? ($idea->audience === 'everyone' ? t('Everybody sees it first now.') : t('It is the first page now. {who}.', ['who' => Idea::shownTo($idea)])) : ($for === 'me' ? t('You see it first now.') : t('It is not the first page any more.'));
    $outcome->go = '/';
};
