<?php
namespace Collective;

/**
 * Shows what has happened, with the changes and a button for taking each of them back.
 *
 *     $post = make('post', ['title' => 'Old'], ada()); Action::run('edit', $post, ['title' => 'New'], ada());
 *     $html = (string) History::show(History::of(['idea' => $post->id]), true);
 *     [str_contains($html, '<del>Old</del>'), str_contains($html, '<ins>New</ins>'), str_contains($html, 'action="/do/undo"')]  →  [true, true, true]
 *     $list = make('collection', ['title' => 'Best of'], ada()); Action::run('collect', $post, ['into' => [$list->id]], ada());
 *     str_contains(History::show(History::of(['idea' => $post->id]), true), '<ins>Best of · Collection')  →  true
 */
return function (array $rows, bool $mayUndo = false, bool $showsIdea = false): Html {
    if (! $rows) { return Html::p(t('Nothing has happened yet.'), ['class' => 'muted']); }
    Idea::many(array_merge(array_column($rows, 'person'), array_column($rows, 'idea')));
    $words = static fn (mixed $value) => $value === null || $value === '' || $value === [] ? '–' : (is_array($value) ? Text::excerpt(htmlspecialchars(json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)), 160) : Text::excerpt((string) $value, 400));
    return Html::ol(['class' => 'lines history'], array_map(static function ($row) use ($mayUndo, $showsIdea, $words) {
        $actor = $row['person'] ? Idea::get($row['person']) : null;
        $idea = $row['idea'] ? Idea::get($row['idea']) : null;
        $action = Actions::find($row['action']);
        $fields = $idea ? Field::all($idea->kind) : [];
        $changes = [];
        foreach ((array) $row['became'] as $name => $value) { if (! in_array($name, ['changed', 'revision', 'edited', 'score', 'summary', 'ends'], true)) { $changes[] = Html::div(Html::span(t((string) ($fields[$name]->title ?? ($idea ? null : Settings::find($name)?->title) ?? $name)) . ': ', ['class' => 'muted']), Html::del($words($row['was'][$name] ?? null)), ' ', Html::ins($words($value)), ['class' => 'small']); } }
        // What has been connected, and what no longer is: as far as whoever looks may see it
        foreach ((array) ($row['was']['_links'] ?? []) as [$source, , $target, $old]) {
            $other = Idea::get($source === (int) $row['idea'] ? $target : $source);
            if ($other && Person::current()->sees($other)) { $changes[] = Html::div($old ? Html::del($other->inFull()) : Html::ins($other->inFull()), ['class' => 'small']); }
        }
        return Html::li(['class' => 'line'], $actor ? $actor->avatar('small') : Icon::show('bot'), Html::div(['class' => 'grow'], Html::div(Html::b($actor?->title ?? t('The network')), ' · ', $action?->said ? t((string) $action->said) : ($action?->called('Do', [], $idea) ?? $row['action']), $showsIdea && $idea ? [' · ', Html::a($idea->headline(80), ['href' => $idea->url()])] : null, $row['via'] !== 'page' && $row['via'] !== '' ? Html::span(' · ' . t($row['via']), ['class' => 'muted']) : null), $changes, Html::div(['class' => 'muted small'], Time::show($row['happened']), $row['undone'] ? ' · ' . t('taken back') : null)),
            $mayUndo && $row['was'] !== null && ! $row['undone'] ? Html::form(['method' => 'post', 'action' => '/do/undo'], Html::input(['type' => 'hidden', 'name' => 'step', 'value' => $row['id']]), Html::button(Icon::show('undo'), t('Take back'), ['class' => 'small-button'])) : null);
    }, $rows));
};
