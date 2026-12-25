<?php
namespace Collective;

/**
 * Shows what has happened, with the changes and a button for taking each of them back.
 *
 *     $post = make('post', ['title' => 'Old'], ada()); Action::run('edit', $post, ['title' => 'New'], ada());
 *     $html = (string) History::show(History::of(['thing' => $post->id]), true);
 *     [str_contains($html, '<del>Old</del>'), str_contains($html, '<ins>New</ins>'), str_contains($html, 'action="/do/undo"')]  →  [true, true, true]
 */
return function (array $rows, bool $mayUndo = false, bool $showsThing = false): Html {
    if (! $rows) { return Html::p(t('Nothing has happened yet.'), ['class' => 'muted']); }
    Thing::many(array_merge(array_column($rows, 'person'), array_column($rows, 'thing')));
    $words = static fn (mixed $value) => $value === null || $value === '' || $value === [] ? '–' : (is_array($value) ? Text::excerpt(htmlspecialchars(json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)), 160) : Text::excerpt((string) $value, 400));
    return Html::ol(['class' => 'lines history'], array_map(static function ($row) use ($mayUndo, $showsThing, $words) {
        $actor = $row['person'] ? Thing::get($row['person']) : null;
        $thing = $row['thing'] ? Thing::get($row['thing']) : null;
        $action = Actions::find($row['action']);
        $fields = $thing ? Field::all($thing->kind) : [];
        $changes = [];
        foreach ((array) $row['became'] as $name => $value) { if (! in_array($name, ['changed', 'revision', 'edited', 'score', 'summary', 'ends'], true)) { $changes[] = Html::div(Html::span(t((string) ($fields[$name]->title ?? ($thing ? null : Settings::find($name)?->title) ?? $name)) . ': ', ['class' => 'muted']), Html::del($words($row['was'][$name] ?? null)), ' ', Html::ins($words($value)), ['class' => 'small']); } }
        return Html::li(['class' => 'line'], $actor ? $actor->avatar('small') : Icon::show('bot'), Html::div(['class' => 'grow'], Html::div(Html::b($actor?->title ?? t('The network')), ' · ', t((string) ($action?->said ?? $action?->title ?? $row['action'])), $showsThing && $thing ? [' · ', Html::a($thing->headline(80), ['href' => $thing->url()])] : null, $row['via'] !== 'page' && $row['via'] !== '' ? Html::span(' · ' . t($row['via']), ['class' => 'muted']) : null), $changes, Html::div(['class' => 'muted small'], Time::show($row['happened']), $row['undone'] ? ' · ' . t('taken back') : null)),
            $mayUndo && $row['was'] !== null && ! $row['undone'] ? Html::form(['method' => 'post', 'action' => '/do/undo'], Html::input(['type' => 'hidden', 'name' => 'step', 'value' => $row['id']]), Html::button(Icon::show('undo'), t('Take back'), ['class' => 'small-button'])) : null);
    }, $rows));
};
