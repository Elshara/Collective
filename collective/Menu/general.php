<?php
namespace Collective;

/**
 * Returns what can be done only as soon as something is open: with an idea, with a list, on a page. A toolbar can hold it all the same, and has it wherever it fits.
 *
 *     Person::current(ada());
 *     $general = array_column(Menu::at('/')->general(), 'title', 'key');
 *     [$general['do:undo?step=last'], $general['deed:pin'], $general['deed:edit?step=title'], $general['do:set_view?step=display'], $general['at:/details?about={idea}']]  →  ['Undo', 'Pin', 'Title', 'Shown as', 'Details']
 *     array_intersect(['deed:suspend', 'deed:edit?step=came', 'insert:text'], array_keys($general))  →  []
 *     Person::current(olivia());
 *     isset(array_column(Menu::at('/')->general(), 'title', 'key')['insert:text'])  →  true
 */
return function (Menu $menu): array {
    $person = $menu->person;
    $deeds = array_filter(Actions::all(), static fn ($action) => ! $action->inner && ! $action->idea && ! in_array($action->on, ['nothing', 'kind'], true) && Action::mayEver($action, $person));
    $of = static fn (string $says, array $all) => array_map(static fn ($what, $icon) => ['key' => $what, 'title' => (string) $menu->means($what), 'icon' => (string) $icon, 'says' => $says, 'way' => [$says]], array_keys($all), $all);
    $keyed = static fn (string $before, array $words) => array_combine(array_map(static fn ($name) => $before . $name, array_keys($words)), array_map(static fn ($word) => $word->icon ?: ($word instanceof Field ? $word->type()->icon : ''), $words));
    $fields = array_filter(Field::all('post'), static fn ($field) => ! $field->inner && ! $field->type()->is('hidden'));
    $all = [
        ...$of(t('what you have done last'), ['do:undo?step=last' => 'undo']),
        ...$of(t('with the idea that is open'), $keyed('deed:', $deeds) + $keyed('deed:edit?step=', $fields) + ['at:/details?about={idea}' => 'info', 'at:/history?idea={idea}' => 'history', 'at:/same?about={idea}' => 'code', 'at:/export?about={idea}' => 'download', 'at:/share?about={idea}' => 'globe']),
        ...$of(t('with the list that is open'), $keyed('do:set_view?step=', Action::fields(Actions::get('set_view'), [], ['of' => '/people'])) + ['do:only' => 'filter', 'do:several' => 'list-checks', 'at:/export?of={list}' => 'download']),
        ...$person->may('publish', 'page') ? $of(t('on the page that is open'), $keyed('insert:', Kind::pieces())) : [],
    ];
    return array_values(array_filter($all, static fn ($one) => $one['title'] !== ''));
};
