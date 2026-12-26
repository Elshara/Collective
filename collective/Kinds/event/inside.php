<?php
namespace Collective;

/**
 * Lets people answer the invitation with one click, and shows how many come.
 *
 *     $event = make('event', ['time' => ['from' => time() + 9000]], ada()); Person::current(ben());
 *     str_contains($event->word()->inside($event), '<button name="value" value="yes" aria-pressed="false">')  →  true
 *     Action::run('attend', $event, ['value' => 'yes', 'number' => '2'], ben());
 *     $html = (string) $event->word()->inside($event);
 *     [str_contains($html, 'value="yes" aria-pressed="true"'), str_contains($html, '3 people come')]  →  [true, true]
 */
return function (Idea $event, bool $isWhole = false): Html {
    $person = Person::current();
    $kind = $event->word();
    $mine = $person->id ? Link::value($person->id, 'attends', $event->id) : null;
    $number = $mine === null ? 0 : (int) Db::value('SELECT number FROM {link} WHERE source = ? AND relation = \'attends\' AND target = ?', [$person->id, $event->id]);
    $counts = Db::pairs('SELECT value, SUM(1 + COALESCE(number, 0)) FROM {link} WHERE target = ? AND relation = \'attends\' GROUP BY value', [$event->id]);
    $coming = (int) ($counts['yes'] ?? 0);
    $free = $event->seats ? max(0, (int) $event->seats - $coming) : null;
    $choices = ['yes' => [$mine === 'waits' ? t('On the waiting list') : t('I will come'), 'check'], 'maybe' => [t('Maybe'), 'help-circle'], 'no' => [t('I cannot come'), 'close']];
    $form = ! Action::fits(Actions::get('attend'), $event) && ! Action::begins(Actions::get('attend'), $event) ? null : Html::form(['method' => 'post', 'action' => '/do/attend', 'data-does' => 'act', 'class' => 'switch-row'], Html::input(['type' => 'hidden', 'name' => 'about', 'value' => $event->id]), $number ? Html::input(['type' => 'hidden', 'name' => 'number', 'value' => $number]) : null,
        array_map(static fn ($value, $choice) => Html::button(['name' => 'value', 'value' => $value, 'aria-pressed' => $mine === $value || $mine === 'waits' && $value === 'yes' ? 'true' : 'false'], Icon::show($choice[1]), Html::span($choice[0])), array_keys($choices), $choices));
    $text = $coming ? ($event->ends && $event->ends < time() ? Text::count($coming, 'One person was there', '{n} people were there') : Text::count($coming, 'One person comes', '{n} people come')) : '';
    $isListed = $kind->showsGuests($event, $person);
    return Html::join([$form,
        $mine === 'yes' && $form ? Html::p(['class' => 'small'], $number ? Text::count($number, 'You bring one person along.', 'You bring {n} people along.') . ' ' : null, Html::a($number ? t('Change the number') : t('Do you bring somebody along?'), ['href' => "/do/attend?about=$event->id&value=yes", 'data-does' => 'ask', 'rel' => 'nofollow'])) : null,
        Html::div(['class' => 'row small'], $isListed && $coming ? Idea::faces(Link::sources($event->id, 'attends', 8, 'yes'), $text, $event->url() . '#guests') : ($text !== '' ? Html::span($text) : null),
            $free !== null && (! $event->ends || $event->ends > time()) ? Html::span($free ? Text::count($free, 'One place is free', '{n} places are free') : t('All places are taken'), ['class' => 'muted']) : null,
            $event->time ? Html::a(['href' => $event->url() . '.ics', 'class' => 'button plain small-button', 'download' => true], Icon::show('calendar-plus'), Html::span(t('Into my calendar')), Html::span(': ' . $event->headline(50), ['class' => 'only-heard'])) : null)]);
};
