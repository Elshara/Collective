<?php
namespace Collective;

/**
 * Says what a notice is about, with links or without.
 *
 *     $post = make('post', ['title' => 'Roses'], ada()); Action::run('like', $post, [], ben());
 *     Notice::text(Notice::of(ada())[0])  →  'Ben likes “Roses”'
 *     Action::run('like', $post, [], cora());
 *     Notice::text(Notice::of(ada())[0])  →  'Cora and one other person like “Roses”'
 *     Notice::text(Notice::of(ada())[0], true)  →  '<b>Cora</b> and one other person like <b>Roses</b>'
 */
return function (array $row, bool $isHtml = false): string|Html {
    $notice = Notices::get($row['type']);
    $actor = $row['actor'] ? Idea::get($row['actor']) : null;
    $idea = $row['idea'] ? Idea::get($row['idea']) : null;
    $data = $row['data'];
    $values = ['actor' => $actor ? $actor->headline(60) : t('Somebody'), 'idea' => $idea ? ($idea->id === $row['person'] ? t('you') : $idea->headline(80)) : ''];
    if (isset($data['title'])) { $values['title'] = t((string) $data['title']); }
    if (isset($data['action'])) { $values['title'] = t((string) (Actions::find((string) $data['action'])?->title ?? $data['action'])); }
    foreach (['done', 'message'] as $name) { if (isset($data[$name])) { $values[$name] = is_int($data[$name]) ? Text::number($data[$name]) : (string) $data[$name]; } }
    if ($notice->can('values')) { $values = $notice->values($row, $idea) + $values; }
    $text = $row['others'] > 0 && $notice->many ? $notice->many : $notice->text;
    $others = Text::count((int) $row['others'], 'one other person', '{n} others');
    if ($isHtml) { return Text::html((string) $text, array_map(static fn ($value) => Html::b($value), $values) + ['others' => $others]); }
    if ($values['idea'] !== '' && $idea->id !== $row['person']) { $values['idea'] = t('“{text}”', ['text' => $values['idea']]); }
    return t((string) $text, $values + ['others' => $others]);
};
