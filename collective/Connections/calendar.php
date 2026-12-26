<?php
namespace Collective;

return ['title' => 'Calendar', 'icon' => 'calendar', 'order' => 12, 'show' => static function (Person $person): ?Html {
    if (! isset(Kind::used()['event'])) { return null; }
    $key = $person->id ? ['key' => $person->pass('feed')] : [];
    $row = static function (string $title, array $query) use ($key) {
        $address = Request::origin() . '/events/feed.ics' . ($query + $key ? '?' . http_build_query($query + $key) : '');
        return Html::li(['class' => 'line'], Icon::show('calendar'), Html::div($title, ['class' => 'grow']), Html::raw('<a class="button small-button" aria-label="' . htmlspecialchars(t('Subscribe to “{title}”', ['title' => $title])) . '" href="' . htmlspecialchars(preg_replace('/^https?/', 'webcal', $address)) . '">' . htmlspecialchars(t('Subscribe')) . '</a>'), Html::button(['type' => 'button', 'class' => 'small-button', 'data-does' => 'copy', 'data-text' => $address, 'data-only' => 'with-script', 'hidden' => true, 'aria-label' => t('Copy the address of “{title}”', ['title' => $title])], Icon::show('copy'), t('Copy')));
    };
    return Html::join([Html::p(t('The calendar on your phone or computer keeps itself up to date with the events from here.')), Html::ul(['class' => 'lines'], $row(t('All events'), []), $person->id ? $row(t('Events that I am coming to'), ['where' => [['me', 'coming']]]) : null, $person->id ? $row(t('Events of my spaces'), ['where' => [['place', 'joined']]]) : null)]);
}];
