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
    $actor = $row['actor'] ? Thing::get($row['actor']) : null;
    $thing = $row['thing'] ? Thing::get($row['thing']) : null;
    $data = $row['data'];
    $values = ['actor' => $actor ? $actor->headline(60) : t('Somebody'), 'thing' => $thing ? ($thing->id === $row['person'] ? t('you') : $thing->headline(80)) : ''];
    if (isset($data['title'])) { $values['title'] = t((string) $data['title']); }
    if (isset($data['action'])) { $values['title'] = t((string) (Actions::find((string) $data['action'])?->title ?? $data['action'])); }
    foreach (['done', 'message'] as $name) { if (isset($data[$name])) { $values[$name] = is_int($data[$name]) ? Text::number($data[$name]) : (string) $data[$name]; } }
    if ($notice->can('values')) { $values = $notice->values($row, $thing) + $values; }
    $text = $row['others'] > 0 && $notice->many ? $notice->many : $notice->text;
    $others = Text::count((int) $row['others'], 'one other person', '{n} others');
    if ($isHtml) { return Text::html((string) $text, array_map(static fn ($value) => Html::b($value), $values) + ['others' => $others]); }
    if ($values['thing'] !== '' && $thing->id !== $row['person']) { $values['thing'] = t('“{text}”', ['text' => $values['thing']]); }
    return t((string) $text, $values + ['others' => $others]);
};
