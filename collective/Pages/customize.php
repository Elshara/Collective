<?php
namespace Collective;

/**
 * What the button "Customize" opens: everything of which the network consists, as cards with sentences to fill in. Below them,
 * folded, six levels with everything else, each built from the one before: the system, the roles, the person, the actions,
 * the interactions, the views. Which page belongs to which level says its fact "level"; the settings of the network say it too.
 */
return ['title' => 'Customize', 'about' => 'Say what things are, by filling in blanks', 'icon' => 'sliders', 'who' => ['member'], 'pops' => true, 'show' => static function (Page $page): Html {
    $person = Person::current();
    $words = array_merge(...array_values(Page::parts('manage')), ...array_values(Page::parts('settings')));
    $may = $person->may('configure');
    $of = static function (string $level) use ($words, $may): array {
        $ways = [];
        foreach ($words as $address => $word) { if ($word->level === $level) { $ways[] = [$address, t((string) $word->title), (string) $word->icon, t((string) $word->about)]; } }
        if ($may) { foreach (Settings::all() as $setting) { if ($setting->level === $level && ! $setting->inner) { $ways[] = ["/do/configure?only=$setting->name", t((string) $setting->title), 'settings', t((string) $setting->help), true]; } } }
        return $ways;
    };
    $kinds = static fn (array $names) => array_values(array_filter(array_map(static fn ($name) => $person->may('publish', $name) ? ["/do/publish?kind=$name", Kinds::get($name)->called('New'), (string) Kinds::get($name)->icon, t((string) Kinds::get($name)->about), true] : null, $names)));
    $levels = [
        'system' => [t('1. The system'), $of('system')],
        'roles' => [t('2. The roles'), [...$of('roles'), ...$kinds(['role'])]],
        'person' => [t('3. You'), [["/do/edit?about=$person->id", t('My profile'), 'user', t('Name, picture, words about me'), true], ...$of('person')]],
        'actions' => [t('4. The actions'), [...$of('actions'), ...$kinds(['action', 'automation'])]],
        'interactions' => [t('5. The interactions'), $of('interactions')],
        'views' => [t('6. The views'), [...$of('views'), ['/view', t('What is shown, and how'), 'eye', t('Displays, order, start page, shortcuts'), true]]],
    ];
    return Talk::pop($page, Talk::shapes(), Html::details(['class' => 'more'], Html::summary(t('Everything else, level by level')), Html::div(['data-does' => 'sieve'],
        Html::label(['class' => 'sieve', 'data-only' => 'with-script', 'hidden' => true], Html::span(t('What do you want to change?'), ['class' => 'only-heard']), Html::input(['type' => 'search', 'placeholder' => t('What do you want to change?')])),
        array_map(static fn ($level) => Talk::tiles($level[1], $level[0]), $levels))),
        $person->may('update') ? Html::p(t('Version {version}, here since {time}.', ['version' => COLLECTIVE_VERSION, 'time' => Time::date((int) (@filemtime(NF_APP_BASE . '/private/source.txt') ?: filemtime(NF_APP_BASE . '/runtime/bootstrap.php')), t('j F, H:i'))]), ' ', Html::a(t('What is new'), ['href' => '/manage/news']), ['class' => 'muted small']) : null,
        Html::form(['method' => 'post', 'action' => '/do/sign_out', 'class' => 'sign-out'], Html::button(Icon::show('log-out'), t('Sign out'), ['class' => 'plain'])));
}];
