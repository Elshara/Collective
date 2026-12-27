<?php
namespace Collective;

/**
 * Shows a list as it was chosen, and keeps this way of seeing it if that is wanted: as the usual one, as the start page, or as
 * a shortcut.
 *
 *     $set = fn ($values, $who) => Action::run('set_view', null, $values + ['of' => '/photos', '_form' => '1', 'display' => 'table', 'sort' => 'best', 'size' => '20', 'keep' => 'now'], $who);
 *     $set([], ada())->go  →  '/photos?sort=best&display=table'
 *     $set(['keep' => 'usual'] , ada()); $set(['keep' => 'shortcut', 'title' => 'Best photos'], ada()); $set(['keep' => 'start'], ada());
 *     $ada = Idea::get(ada()->id);
 *     [$ada->usual, $ada->shortcuts[0]['title'], $ada->starts]  →  [['/photos' => ['sort' => 'best', 'display' => 'table']], 'Best photos', '/photos?sort=best&display=table']
 *     Setting::get('usual')  →  []
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
    $view = View::at((string) ($values['of'] ?? '')) ?? throw new Problem(t('This page does not exist.'), '', 404);
    $facts = $view->facts;
    // Only what is different from how the list is anyway
    $chosen = array_filter([
        'words' => (string) ($values['words'] ?? ''), 'kinds' => array_values((array) ($values['kinds'] ?? [])),
        'where' => array_values(array_filter((array) ($values['where'] ?? []), static fn ($row) => is_array($row) && ! empty(array_values($row)[0]) && ! empty(array_values($row)[1]))),
        'sort' => ($values['sort'] ?? '') === ($facts['sort'] ?? 'newest') ? '' : (string) ($values['sort'] ?? ''), 'turn' => ! empty($values['turn']) ? '1' : '', 'group' => ($values['group'] ?? '') === ($facts['group'] ?? '') ? '' : (string) ($values['group'] ?? ''),
        'display' => ($values['display'] ?? '') === ($facts['display'] ?? 'cards') ? '' : (string) ($values['display'] ?? ''), 'size' => (int) ($values['size'] ?? 20) === min(100, max(10, (int) ($facts['size'] ?? 20))) || (int) ($values['size'] ?? 20) === 20 && ! in_array((int) ($facts['size'] ?? 20), [10, 20, 50, 100], true) ? '' : (string) (int) $values['size'],
    ], static fn ($value) => $value !== '' && $value !== []);
    $address = (new View($facts, [], $view->path))->address($chosen);
    $path = rawurldecode((string) parse_url($view->path, PHP_URL_PATH));
    $keep = (string) ($values['keep'] ?? 'now');
    $outcome->go = $address;
    $outcome->message = $keep === 'now' ? '' : t('Kept.');
    if ($keep === 'now') { return; }
    if (($values['whose'] ?? 'me') === 'everyone' && $keep !== 'shortcut' && $person->may('configure')) {
        Setting::change($keep === 'usual' ? ['usual' => array_filter([$path => $chosen] + (array) Setting::get('usual', [])) ?: null] : ['start' => $address], $outcome);
        $outcome->step = History::add($person, 'set_view', null, $outcome->was ?: null, $outcome->became ?: null);
        return;
    }
    $step = Step::take(static function () use ($person, $keep, $path, $chosen, $address, $values, $view) {
        if ($keep === 'usual') { $person->usual = array_filter([$path => $chosen] + (array) $person->usual); }
        elseif ($keep === 'start') { $person->starts = $address; }
        else { $person->shortcuts = array_slice([['title' => trim((string) ($values['title'] ?? '')) ?: (string) ($view->facts['title'] ?? $path), 'address' => $address, 'icon' => (string) ($view->facts['icon'] ?? 'list-filter')], ...array_filter((array) $person->shortcuts, static fn ($one) => $one['address'] !== $address)], 0, 40); }
        $person->save();
    }, [$person]);
    [$old, $new] = Idea::diff($step->ideas[$person->id], Idea::copyOf($person));
    $outcome->step = History::add($person, 'set_view', $person, $old ?: null, $new ?: null);
};
