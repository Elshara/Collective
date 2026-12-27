<?php
namespace Collective;

/**
 * Shows everything of which a network consists as cards: the network itself, oneself, the profiles, each format, and an empty one.
 * Each says in its sentences how it is made, and opens them to be filled in differently. Only what somebody may change is there.
 *
 *     Person::current(olivia());
 *     $html = (string) Talk::shapes();
 *     [str_contains($html, '/do/shape_network'), str_contains($html, '/do/shape?kind=person'), str_contains($html, '/do/shape?kind=event'), str_contains($html, 'It holds a picture')]  →  [true, true, true, true]
 *     Person::current(ada());
 *     $html = (string) Talk::shapes();
 *     [str_contains($html, '/do/shape_me'), str_contains($html, '/do/shape?kind=event')]  →  [true, false]
 */
return function (): Html {
    $person = Person::current();
    $says = static function (string $action, array $values = []): string { $word = Actions::get($action); $says = preg_replace('/^[^.{]*\{title\}\.\s*/u', '', $word->sentences([], $values)); return Text::excerpt(htmlspecialchars(Form::told($says, Action::fields($word, [], $values), $values)), 170); }; // the name is the heading of the card already
    $cards = [];
    $icon = (string) Setting::get('icon');
    if ($person->may('shape_network')) { $cards[] = ['/do/shape_network', t('The network'), $icon !== '' ? Html::img(['src' => File::resized($icon, 96, '1:1'), 'alt' => '', 'class' => 'thumbnail']) : Icon::show('home'), $says('shape_network')]; }
    $cards[] = ['/do/shape_me', $person->title, Idea::avatar($person, 'small', false), $says('shape_me')];
    if ($person->may('shape')) {
        $cards[] = ['/do/shape?kind=person', t('Profiles'), Icon::show('user'), $says('shape', ['kind' => 'person'])];
        foreach (Kind::used() as $kind) { $cards[] = ["/do/shape?kind=$kind->name", $kind->called('Section'), Icon::show($kind->icon), $says('shape', ['kind' => $kind->name])]; }
        $cards[] = ['/do/shape', t('Something of my own'), Icon::show('shapes'), t('A new format: fill in the blanks, and everybody can use it.')];
        // What came ready-made and has not been used is only in the way
        $has = Db::pairs('SELECT kind, COUNT(*) FROM {idea} WHERE state <> \'deleted\' GROUP BY kind');
        $unused = array_filter(Kind::used(), static fn ($kind) => ! $kind->idea && ! $kind->places && empty($has[$kind->name]));
        if ($unused) { $cards[] = ['/do/empty_shelf', t('A blank slate'), Icon::show('square'), Text::count(count($unused), 'Take away the ready-made format that nobody has used.', 'Take away the {n} ready-made formats that nobody has used. What people have posted stays.')]; }
    }
    return Html::ul(['class' => 'shapes'], array_map(static fn ($card) => Html::li(['class' => 'shape', 'data-sieved' => 'one'], $card[2], Html::div(Html::h3(Html::a($card[1], ['href' => $card[0], 'data-does' => 'ask'])), Html::p($card[3]))), $cards));
};
