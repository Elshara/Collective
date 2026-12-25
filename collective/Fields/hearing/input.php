<?php
namespace Collective;

/**
 * Shows a table: for everything that can happen, whether to be told on the page, on the phone and by e-mail.
 *
 *     $html = (string) (new Field('notices', ['type' => 'hearing']))->input(['reply' => ['mail' => 'never']], 'notices');
 *     [str_contains($html, 'name="notices[reply][mail]"'), str_contains($html, '<option value="never" selected>')]  →  [true, true]
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    $own = (array) $value;
    $groups = [];
    $words = Notices::all();
    uasort($words, static fn ($a, $b) => $a->order <=> $b->order);
    foreach ($words as $type => $word) { if (! $word->hidden) { $groups[$word->group][$type] = $word; } }
    $mails = ['now' => t('At once'), 'daily' => t('Once a day'), 'never' => t('Never')];
    $box = static fn (string $type, string $channel, bool $isOn, string $title, bool $isFixed) => Html::td(['class' => 'check'], Html::input(['type' => 'hidden', 'name' => "{$name}[$type][$channel]", 'value' => $isFixed ? '1' : '0']), Html::input(['type' => 'checkbox', 'name' => "{$name}[$type][$channel]", 'value' => '1', 'checked' => $isOn, 'disabled' => $isFixed, 'aria-label' => $title]));
    return Html::div(['class' => 'sheet matrix'], Html::table(Html::thead(Html::tr(Html::th(t('What'), ['scope' => 'col']), Html::th(t('Here'), ['scope' => 'col', 'class' => 'check']), Html::th(t('On the phone'), ['scope' => 'col', 'class' => 'check']), Html::th(t('By e-mail'), ['scope' => 'col']))),
        array_map(static fn ($group, $of) => Html::tbody(Html::tr(Html::th(t($group), ['scope' => 'rowgroup', 'colspan' => 4, 'class' => 'matrix-group'])), array_map(static function ($type, $word) use ($own, $name, $box, $mails) {
            $now = (array) ($own[$type] ?? []) + ['site' => $word->site, 'push' => $word->push, 'mail' => $word->mail];
            $title = t((string) $word->title);
            return Html::tr(Html::th($title, ['scope' => 'row']), $box($type, 'site', (bool) $now['site'] || $word->required, "$title: " . t('Here'), (bool) $word->required), $box($type, 'push', (bool) $now['push'], "$title: " . t('On the phone'), false),
                Html::td(Html::select(['name' => "{$name}[$type][mail]", 'aria-label' => "$title: " . t('By e-mail')], array_map(static fn ($id, $text) => Html::option($text, ['value' => $id, 'selected' => $id === $now['mail']]), array_keys($mails), $mails))));
        }, array_keys($of), $of)), array_keys($groups), $groups)));
};
