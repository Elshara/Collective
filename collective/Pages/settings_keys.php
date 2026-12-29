<?php
namespace Collective;

/** The keys with which programs use the network for somebody. A new one is shown a single time: the address holds it sealed. */
return ['title' => 'Keys for programs', 'about' => 'Let a script, an app or a device read here, or do something for you', 'menu' => 'settings/mine', 'icon' => 'key', 'who' => ['member'], 'part' => 'settings', 'group' => 'Account', 'order' => 35, 'inPerson' => true, 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $page->trail = ['/settings' => t('Settings')];
    $person = Person::current();
    $keys = Pass::of($person);
    $new = null;
    $sealed = $page->query['new'] ?? '';
    $key = is_string($sealed) && $sealed !== '' ? (string) Secret::open($sealed) : '';
    $row = $key === '' ? null : Db::row('SELECT * FROM {pass} WHERE code = ? AND person = ? AND type = \'key\'', [hash('sha256', $key), $person->id]);
    if ($row && ($pass = new Pass($row)) && $pass->works() && ! $pass->isShown) {
        $pass->note(['shown' => true]);
        $page->headers['Referrer-Policy'] = 'no-referrer';
        $new = Html::section(['class' => 'card'], Html::h2(t('Your new key: {title}', ['title' => $pass->title])),
            Html::p(t('Copy it now, please. It is not shown again: the network itself keeps only a mark by which it knows it. If it gets lost, make a new one.')),
            Api::copied($key, t('The key'), t('Copy the key')), Html::p(t('Whoever has it can use it like you. {limits}', ['limits' => $pass->told()])),
            Html::p(t('Try it:')), Api::copied(Api::request('/' . (array_key_first(array_column(Kind::used(), null, 'address')) ?? 'people'), [], $key), t('The request'), t('Copy the request')));
    }
    $line = static fn (Pass $pass) => Html::li(['class' => 'line'], Icon::show('key'), Html::div(['class' => 'grow'], Html::b($pass->title), Html::div($pass->told()),
            Html::div(['class' => 'muted small'], t('made'), ' ', Time::show($pass->created), ' · ', $pass->used ? [t('last used'), ' ', Time::show($pass->used)] : t('not used yet'), ' · ',
                $pass->isTaken ? t('taken back') : ($pass->expires ? ($pass->works() ? t('works until {day}', ['day' => Time::date($pass->expires, 'j F Y')]) : t('ended on {day}', ['day' => Time::date($pass->expires, 'j F Y')])) : t('works until you take it back')))),
        $pass->works() ? Html::a(t('Take back'), ['href' => "/do/take_back_key?key=$pass->id", 'class' => 'button small-button', 'data-does' => 'ask', 'aria-label' => t('Take back: {title}', ['title' => $pass->title])]) : null);
    $works = array_filter($keys, static fn ($pass) => $pass->works());
    $ended = array_filter($keys, static fn ($pass) => ! $pass->works());
    $may = $person->may('make_key');
    return Html::join([$new,
        Html::section(['class' => 'card'], Html::h2(t('Your keys')), Html::p(t('With a key, a program can do what you can do here, and no more than you allow it: a script, an app on your phone, a weather station that posts a photo each morning.')),
            $works ? Html::ul(['class' => 'lines'], array_map($line, $works)) : Html::p($may ? t('You have no key yet.') : t('Those who manage the network have not allowed you to use keys.'), ['class' => 'muted']),
            $may ? Html::p(Html::a(['href' => '/do/make_key', 'class' => 'button main-button', 'data-does' => 'ask'], Icon::show('plus'), t('Make a key'))) : null,
            $ended ? Html::details(['class' => 'more'], Html::summary(Text::count(count($ended), 'One that does not work any more', '{n} that do not work any more')), Html::ul(['class' => 'lines'], array_map($line, $ended))) : null),
        Html::section(['class' => 'card'], Html::h2(t('How a program uses it')), Html::p(t('Put “/api” in front of any address of the network, and a program gets the same list or the same idea as data. Whatever has a button here can be done by a program as well: as soon as you have a key, each question says how, under “The same in a terminal or a program”.')),
            Html::p(Html::a(t('Everything that programs can do here'), ['href' => '/api?as=text'])))]);
}];
