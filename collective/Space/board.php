<?php
namespace Collective;

/**
 * Makes the page on which hosts and guides look after a space: people who ask, what waits or has been reported, members
 * and their tasks, permissions, and what is in the space.
 *
 *     $space = make('space', ['title' => 'Gardeners', 'joining' => 'ask'], ada()); Link::add(ben()->id, 'asks', $space->id, '', null, ['answers' => ['Because']]);
 *     Person::current(ada());
 *     $html = (string) Space::board($space, new Page(Pages::get('space'), $space->url() . '/manage'));
 *     [str_contains($html, 'Because'), str_contains($html, 'action="/do/accept"')]  →  [true, true]
 */
return function (Space $space, Page $page): Html {
    $person = Person::current();
    $url = $space->url() . '/manage';
    $asks = Db::all('SELECT source, data, created FROM {link} WHERE target = ? AND relation = \'asks\' ORDER BY created LIMIT 100', [$space->id]);
    $button = static fn (string $action, Person $one, string $title, string $class = '') => Html::form(['method' => 'post', 'action' => "/do/$action", 'data-does' => 'act'], Html::input(['type' => 'hidden', 'name' => 'about', 'value' => $one->id]), Html::input(['type' => 'hidden', 'name' => 'place', 'value' => $space->id]), Html::button($title, ['class' => "small-button $class"]));
    $isHost = in_array('host', $person->roles($space), true) || in_array('moderator', $person->rank(), true);
    $guides = array_filter(Idea::many($space->guides()));
    $waiting = new View(['place' => $space->id, 'deep' => true, 'answers' => true, 'states' => ['public', 'waiting', 'hidden', 'deleted'], 'display' => 'table', 'displays' => ['table'], 'bulk' => true, 'columns' => ['title', 'person', 'state', 'published', 'replies', 'menu'], 'size' => 20], $page->query, $url);
    return Html::join([
        $asks ? Html::section(['class' => 'card'], Html::h2(t('People who would like to join')), Html::ul(['class' => 'lines'], array_map(static function ($row) use ($button, $space) {
            $one = Idea::get((int) $row['source']);
            $answers = (array) (json_decode((string) $row['data'], true)['answers'] ?? []);
            return $one instanceof Person ? Html::li(['class' => 'line', 'data-idea' => $one->id], $one->avatar(), Html::div(['class' => 'grow'], Html::a($one->title, ['href' => $one->leads(), 'class' => 'title']), array_map(static fn ($n, $answer) => Html::div(isset($space->questions[$n]) ? Html::b($space->questions[$n] . ' ') : null, (string) $answer, ['class' => 'small']), array_keys($answers), $answers)), $button('accept', $one, t('Let in'), 'main-button'), $button('refuse', $one, t('Refuse'))) : null;
        }, $asks))) : null,
        Html::section(['class' => 'card'], Html::div(['class' => 'row'], Html::h2(t('People who look after the space'), ['class' => 'grow']), $isHost ? Html::a(t('Settings of the space'), ['href' => "/do/edit?about=$space->id", 'class' => 'button small-button']) : null),
            Html::ul(['class' => 'lines'], array_map(static fn ($one) => Html::li(['class' => 'line'], $one->avatar(), Html::div(['class' => 'grow'], Html::a($one->title, ['href' => $one->leads(), 'class' => 'title']), Html::div(t(['host' => 'Host', 'guide' => 'Guide'][$space->roleOf($one)] ?? 'Member'), ['class' => 'muted'])), $isHost && $one->id !== $space->person ? Html::a(t('Change'), ['href' => "/do/appoint?about=$one->id&place=$space->id", 'class' => 'button small-button', 'data-does' => 'ask', 'aria-label' => $one->label(t('Change the task'))]) : null), $guides)),
            $isHost ? Html::p(Html::a(t('Give somebody a task'), ['href' => "/do/appoint_member?place=$space->id", 'data-does' => 'ask']), ' · ', Html::a(t('Who may do what here'), ['href' => $space->url() . '/rules']), ' · ', Html::a(t('Look'), ['href' => "/do/set_own_look?about=$space->id"])) : null),
        Html::section(['aria-labelledby' => 'everything'], Html::h2(t('Everything in this space'), ['id' => 'everything']), $waiting->show()),
    ]);
};
