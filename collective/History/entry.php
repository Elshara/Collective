<?php
namespace Collective;

/**
 * Shows one entry of the history: who has done what, when, and what is different since. What somebody has done with many ideas
 * at once is one entry, and can be taken back as a whole.
 *
 *     $post = make('post', ['title' => 'Old'], ada()); Action::run('edit', $post, ['title' => 'New'], ada()); Person::current(ada());
 *     $entry = static fn () => (string) History::entry([History::of(['idea' => $post->id])[0]], true);
 *     [str_contains($entry(), 'Changed'), str_contains($entry(), 'Take back')]  →  [true, true]
 *     Action::run('undo', null, ['step' => 'last']);
 *     str_contains($entry(), 'Taken back: Changed')  →  true
 */
return function (array $rows, bool $mayUndo = false, bool $showsIdea = false): Html {
    $row = $rows[0];
    $isMany = count($rows) > 1;
    $idea = $row['idea'] ? Idea::get($row['idea']) : null;
    $actor = $row['person'] ? Idea::get($row['person']) : null;
    $taken = History::taken($row);
    $isTakenBack = $taken !== '';
    $action = Actions::find($isTakenBack ? $taken : $row['action']);
    $said = $action ? ($action->said ? t((string) $action->said) : $action->called('Do', [], $idea)) : ($isTakenBack ? '' : $row['action']);
    $way = $isTakenBack ? '' : (string) strtok($row['via'], ' ');
    // Something new has a button for deleting it on its own page
    $canUndo = static fn ($row) => ! in_array($row['idea'], (array) ($row['was']['_made'] ?? []), true) && History::mayTakeBack($row);
    $step = ! $mayUndo ? '' : ($isMany ? ($row['person'] === Person::current()->id && str_contains($row['via'], ' ') && array_filter($rows, $canUndo) ? $row['via'] : '') : ($canUndo($row) ? $row['id'] : ''));
    $link = static fn (Idea $idea) => Html::a($idea->headline(80), ['href' => $idea->url()]);
    return Html::li(['class' => 'line'], $actor ? $actor->avatar('small') : Icon::show('bot'), Html::div(['class' => 'grow'],
        Html::div(Html::b($actor?->title ?? t('The network')), ' · ', $isTakenBack ? ($said === '' ? t('Taken back') : t('Taken back: {what}', ['what' => $said])) : $said,
            $showsIdea && $idea && ! $isMany ? [' · ', $link($idea)] : null, ! in_array($way, ['', 'page'], true) ? Html::span(' · ' . t($way), ['class' => 'muted']) : null),
        ! $isMany ? History::changes($row) : Html::details(['class' => 'more'], Html::summary(Text::count(count($rows), 'One idea', '{n} ideas')), Html::ul(array_map(static fn ($row) => Html::li(($one = Idea::get($row['idea'])) ? $link($one) : null, History::changes($row)), $rows))),
        Html::div(['class' => 'muted small'], Time::show($row['happened']), $row['undone'] ? ' · ' . t('taken back') : null)),
        $step !== '' ? Html::form(['method' => 'post', 'action' => '/do/undo', 'data-does' => 'act'], Html::input(['type' => 'hidden', 'name' => 'step', 'value' => $step]), Html::button(Icon::show($isTakenBack ? 'redo' : 'undo'), $isTakenBack ? t('Do it again') : ($isMany ? t('Take all back') : t('Take back')), ['class' => 'small-button'])) : null);
};
