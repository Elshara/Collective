<?php
namespace Collective;

/**
 * Says what is different since an entry of the history, one line for each change: the old value, struck through, and the new
 * one. Only what people know by a name is told; the program keeps more than that.
 *
 *     $post = make('post', ['title' => 'Old'], ada()); Action::run('edit', $post, ['title' => 'New'], ada()); Person::current(ada());
 *     (string) History::changes(History::of(['idea' => $post->id])[0])  →  '<div class="small"><span class="muted">Title: </span><span class="only-heard">before: </span><del>Old</del> <span class="only-heard">now: </span><ins>New</ins></div>'
 *     $list = make('collection', ['title' => 'Best of'], ada()); Action::run('collect', $post, ['into' => [$list->id]], ada());
 *     str_contains(History::changes(History::of(['idea' => $post->id])[0]), '<ins>Best of · Collection')  →  true
 */
return function (array $row): Html {
    $idea = $row['idea'] ? Idea::get($row['idea']) : null;
    $fields = $idea ? Field::all($idea->kind) : [];
    $switch = Actions::find($row['action'])?->switch; // "Pinned" says it already
    $titles = ['state' => 'State', 'kind' => 'Kind', 'person' => 'Written by', 'name' => 'Address', 'why' => 'Reason', 'until' => 'Until', 'role' => 'Role', 'published' => 'Published'];
    $words = static fn (mixed $value) => $value === null || $value === '' ? '–' : (is_bool($value) ? t($value ? 'yes' : 'no') : Text::excerpt(htmlspecialchars((string) $value), 400));
    $heard = static fn (string $word) => Html::span(t($word) . ': ', ['class' => 'only-heard']); // what is struck through sounds like everything else
    $lines = [];
    foreach ((array) $row['became'] as $name => $value) {
        if ($name === $switch) { continue; }
        $title = $idea ? (isset($fields[$name]) && ! $fields[$name]->inner ? $fields[$name]->title : ($titles[$name] ?? null)) : (Settings::find((string) $name)?->title ?? $name);
        if ($title === null) { continue; }
        [$old, $new] = $idea ? [History::words($idea, $name, $row['was'][$name] ?? null), History::words($idea, $name, $value)] : (is_array($value) || is_array($row['was'][$name] ?? null) ? History::differs($row['was'][$name] ?? null, $value) : [$words($row['was'][$name] ?? null), $words($value)]);
        $lines[] = [Html::span(t((string) $title) . ': ', ['class' => 'muted']), $heard('before'), Html::del($old), ' ', $heard('now'), Html::ins($new)];
    }
    // What has been connected, and what no longer is
    foreach ((array) ($row['was']['_links'] ?? []) as [$source, $relation, $target, $old, $new]) {
        $other = in_array($relation, ['holds', 'member', 'writes', 'invites'], true) && ! $old !== ! $new ? Idea::get($source === $row['idea'] ? $target : $source) : null;
        if ($other) { $lines[] = [Html::span(t($old ? 'No longer connected with' : 'Connected with') . ': ', ['class' => 'muted']), $old ? Html::del($other->inFull()) : Html::ins($other->inFull())]; }
    }
    $others = Idea::many(array_keys((array) ($row['was']['_ideas'] ?? [])));
    if ($others) { $lines[] = [Html::span(t('Changed with it') . ': ', ['class' => 'muted']), Text::titles(array_slice($others, 0, 5)), count($others) > 5 ? ' ' . Text::count(count($others) - 5, 'and one more', 'and {n} more') : null]; }
    return Html::join(array_map(static fn ($line) => Html::div($line, ['class' => 'small']), $lines));
};
